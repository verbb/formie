import { setFormBrowserRequestOptions } from '#utils/request-profile';
import { assertBrowserModuleManifest } from '@verbb/formie-core';
import type {
    FormieClient,
    FormieFormInstance,
    FormMountOptions,
} from '#contracts/client';
import { bindLegacyDomEventCompatibility } from '#compatibility/dom-adapter';
import { resolveLegacyCompatibilityOptions } from '#compatibility/event-map';
import { bindLegacyValidatorCompatibility } from '#compatibility/validator-adapter';
import type { FormAction, FormMode, FormTransport } from '#contracts/common';
import type { BrowserModuleDefinition, BrowserModuleInstance } from '#contracts/modules';
import type { FormEndpointPayload, BrowserModuleEntry, FormSubmitResult } from '#contracts/schema';
import type { ThemeClassMap } from '#contracts/theme';
import { bindFormEventInstance, dispatchFormieDomEvent } from '#core/dom-events';
import { getErrorAriaLivePreference } from '#core/error-aria-live';
import { dispatchPageClientEventForSubmit, dispatchPendingClientEventsFromForm } from '#core/page-client-event';
import { syncPageTabErrors } from '#core/page-tab-errors';
import {
    enhanceServerRenderedFieldErrors,
    focusFirstValidationError,
    hasServerRenderedValidationErrors,
    restoreLostValidationFocus,
} from '#core/validation-focus';
import { clearSubmitFeedback, executeAjaxSubmitFlow, shouldKeepSubmitLoading } from '#core/submit-flow';
import { applySubmitResultUi, renderFieldErrors, renderFormErrors } from '#core/submit-result-ui';
import { applyPageState, clearSubmitLoading, scrollToFormTop, setSubmitLoading } from '#core/submit-result-state';
import { handleRevisePageAction, handleRevisePageTab, isReviseForm, showRevisePageWithErrors } from '#core/revise-pages';
import { EventBus } from '#events/event-bus';
import { ModuleRegistry } from '#modules/registry';
import { loadModulesFromManifest, type BrowserModuleRuntime } from '#modules/loader';
import { registerThemeClassMap } from '#theme/theme-classes';
import { runSubmitPipeline } from '#submit/pipeline';
import { clearSubmissionOnUnload, requestGraphqlRender, requestRefreshTokens, requestRender, requestSetPage } from '#transport/forms-api';
import { ensureFormStartedAt, stampFormSubmittedAt } from '#utils/form-started-at';
import { createDebug } from '#utils/debug';
import { waitForElementRemoval } from '#utils/async';
import { createFormUnloadWarningGuard } from '#utils/unload-warning';
import { getValidationScope } from '#validation/scope';
import { FormieValidator } from '#validation/validator';
import { bindSubmitReadiness } from '#validation/submit-readiness';
import { bindEnterKeyGuard } from '#validation/enter-key-guard';

type InternalInstanceState = {
    options: FormMountOptions;
    bus: EventBus;
    form: HTMLFormElement | null;
    validator: FormieValidator | null;
    modules: BrowserModuleRuntime;
    unbinds: Array<() => void>;
    instance: FormieFormInstance;
    unbindEventContext: () => void;
};

type FormWithValidationApi = HTMLFormElement & {
    formieValidation?: FormieValidator;
};

const ROOT_SELECTORS = '[data-formie]:not([data-formie-init="false"]), [data-formie-form]:not([data-formie-init="false"])';
const DEFAULT_SUBMIT_DELAY_MS = 300;
const DEFAULT_HEADLESS_RENDER_ACTION = '/actions/formie/server/forms/render';
const DEFAULT_HEADLESS_GRAPHQL_ENDPOINT = '/api';
const DEFAULT_HEADLESS_REFRESH_TOKENS_ACTION = '/actions/formie/server/forms/refresh-tokens';
const DEFAULT_HEADLESS_SUBMIT_ACTION = '/actions/formie/server/submissions/submit';
const DEFAULT_HEADLESS_SET_PAGE_ACTION = '/actions/formie/server/submissions/set-page';
const DEFAULT_HEADLESS_CLEAR_SUBMISSION_ACTION = '/actions/formie/server/submissions/clear-submission';
const DEFAULT_FILE_UPLOAD_HYDRATE_ACTION = '/actions/formie/file-upload/hydrate';
const DEFAULT_SUMMARY_ACTION = '/actions/formie/fields/get-summary-html';
const debug = createDebug('general', 'client');
const compatibilityWarnings = new Set<string>();

function parseBooleanOption(value: string | undefined, defaultValue: boolean): boolean {
    if (value == null || value === '') {
        return defaultValue;
    }

    const normalized = value.toLowerCase();

    return !(normalized === 'false' || normalized === '0' || normalized === 'off');
}

function inferStaticCacheOnLoadFromDataset(dataset: DOMStringMap): boolean {
    if (dataset.formieRefreshTokens != null) {
        return parseBooleanOption(dataset.formieRefreshTokens, true);
    }

    if (dataset.formieStaticCache != null) {
        return parseBooleanOption(dataset.formieStaticCache, true);
    }

    return false;
}

function inferOptionsFromElement(target: Element): FormMountOptions {
    const dataset = target instanceof HTMLElement ? target.dataset : ({} as DOMStringMap);

    return {
        mode: 'server-rendered',
        transport: (dataset.formieTransport as FormTransport) || 'rest',
        profile: dataset.formieRequestProfile as FormMountOptions['profile'],
        formHandle: dataset.formieHandle,
        endpoint: dataset.formieEndpoint,
        staticCache: inferStaticCacheOnLoadFromDataset(dataset),
        autoVisible: parseBooleanOption(dataset.formieAutoVisible, true),
        compatibility: parseBooleanOption(dataset.formieCompatibility, false),
    };
}

function normalizeMode(mode: FormMountOptions['mode'] | undefined): FormMode {
    if (mode && mode !== 'server-rendered') {
        throw new Error('@verbb/formie-browser enhances server-rendered HTML only. Use @verbb/formie-core for client-rendered forms.');
    }
    return 'server-rendered';
}

function normalizeTransport(transport: FormMountOptions['transport'] | undefined): FormTransport {
    return transport || 'rest';
}

function getFormFromTarget(target: Element): HTMLFormElement | null {
    if (target instanceof HTMLFormElement) {
        return target;
    }

    return target.querySelector('form');
}

function warnCompatibilityOnce(key: string, message: string): void {
    if (compatibilityWarnings.has(key)) {
        return;
    }

    compatibilityWarnings.add(key);
    debug.warn(message);
}

function resolveEndpointAgainstBase(endpoint: string, baseEndpoint?: string): string {
    if (!endpoint) {
        return endpoint;
    }

    // Absolute endpoint stays untouched.
    try {
        return new URL(endpoint).toString();
    } catch (_error) {
        // fall through
    }

    if (!baseEndpoint) {
        return endpoint;
    }

    try {
        return new URL(endpoint, baseEndpoint).toString();
    } catch (_error) {
        return endpoint;
    }
}

function resolveHeadlessEndpoint(baseOrEndpoint: string | undefined, actionPath: string): string {
    const candidate = (baseOrEndpoint || '').trim();

    if (!candidate) {
        return actionPath;
    }

    if (candidate.includes(actionPath)) {
        return candidate;
    }

    // Explicit action URLs may use a custom trigger, subdirectory or Craft path parameter.
    const actionSuffix = actionPath.replace(/^\/actions/, '');
    try {
        const url = new URL(candidate, window.location.origin);
        if (url.pathname.endsWith(actionSuffix) || Array.from(url.searchParams.values()).some((value) => value.endsWith(actionSuffix))) {
            return candidate;
        }
    } catch (_error) {
        // Keep the existing fallback for bases that cannot be resolved as URLs.
    }

    return resolveEndpointAgainstBase(actionPath, candidate);
}

function resolveHtmlRenderEndpoint(options: FormMountOptions, target: Element): string {
    return resolveHeadlessEndpoint(options.endpoint || (target as HTMLElement).dataset.formieEndpoint, DEFAULT_HEADLESS_RENDER_ACTION);
}

function resolveGraphqlEndpoint(options: FormMountOptions, target: Element): string {
    const candidate = (options.endpoint || (target as HTMLElement).dataset.formieEndpoint || '').trim();

    if (!candidate) {
        return DEFAULT_HEADLESS_GRAPHQL_ENDPOINT;
    }

    if (candidate.includes('/graphql') || candidate.endsWith('/api') || candidate.includes('/actions/graphql/')) {
        return candidate;
    }

    return resolveEndpointAgainstBase(DEFAULT_HEADLESS_GRAPHQL_ENDPOINT, candidate);
}

function resolveRefreshTokensEndpoint(options: FormMountOptions, target: Element): string {
    const endpoint = (target as HTMLElement).dataset.formieRefreshTokensEndpoint
        || getFormFromTarget(target)?.dataset.formieRefreshTokensEndpoint;

    // Server-provided endpoints are complete URLs, not bases for the default action path.
    if (endpoint) {
        return resolveEndpointAgainstBase(endpoint, options.endpoint || (target as HTMLElement).dataset.formieEndpoint);
    }

    return resolveHeadlessEndpoint(
        options.endpoint || (target as HTMLElement).dataset.formieEndpoint,
        DEFAULT_HEADLESS_REFRESH_TOKENS_ACTION,
    );
}

function isOtherOrigin(endpoint: string): boolean {
    try {
        return new URL(endpoint, window.location.href).origin !== window.location.origin;
    } catch (_error) {
        return true;
    }
}

function normalizeServerRenderedUrls(target: Element, form: HTMLFormElement, options: FormMountOptions): void {
    const baseEndpoint = options.endpoint || (target as HTMLElement).dataset.formieEndpoint;
    const existingAction = form.getAttribute('action') || form.dataset.formieSubmitEndpoint;

    // Keep Craft's routing and query parameters; only resolve relative URLs for remote HTML.
    form.setAttribute('action', existingAction
        ? resolveEndpointAgainstBase(existingAction, baseEndpoint)
        : resolveHeadlessEndpoint(baseEndpoint, DEFAULT_HEADLESS_SUBMIT_ACTION));

    form.querySelectorAll<HTMLAnchorElement>('[data-formie-tab-link]').forEach((link) => {
        const existingHref = link.getAttribute('href');
        link.setAttribute('href', existingHref
            ? resolveEndpointAgainstBase(existingHref, baseEndpoint)
            : resolveHeadlessEndpoint(baseEndpoint, DEFAULT_HEADLESS_SET_PAGE_ACTION));
    });

    form.querySelectorAll<HTMLElement>('[data-formie-file-upload-hydrate-endpoint]').forEach((input) => {
        input.setAttribute(
            'data-formie-file-upload-hydrate-endpoint',
            resolveEndpointAgainstBase(input.getAttribute('data-formie-file-upload-hydrate-endpoint') || DEFAULT_FILE_UPLOAD_HYDRATE_ACTION, baseEndpoint),
        );
    });

    // Summary fields otherwise post to the current page, which is only Craft on Craft's own origin.
    // Same-origin mounts keep that, as the page URL also keeps subdirectories and site prefixes.
    const summaryEndpoint = form.getAttribute('data-formie-summary-endpoint');

    if (summaryEndpoint || (baseEndpoint && isOtherOrigin(baseEndpoint))) {
        form.setAttribute('data-formie-summary-endpoint', summaryEndpoint
            ? resolveEndpointAgainstBase(summaryEndpoint, baseEndpoint)
            : resolveHeadlessEndpoint(baseEndpoint, DEFAULT_SUMMARY_ACTION));
    }
}



function parseBooleanDatasetValue(value: string | undefined): boolean {
    if (value == null) {
        return false;
    }

    const normalized = value.trim().toLowerCase();
    return normalized === 'true' || normalized === '1' || normalized === '';
}

function hasAutomaticSubmissionState(form: HTMLFormElement): boolean {
    return parseBooleanOption(form.dataset.formieAutomaticSubmissionState, true);
}

function resolveClearSubmissionEndpoint(options: FormMountOptions, target: Element, form: HTMLFormElement): string {
    if (form.dataset.formieClearSubmissionEndpoint) {
        return resolveEndpointAgainstBase(form.dataset.formieClearSubmissionEndpoint, options.endpoint || (target as HTMLElement).dataset.formieEndpoint);
    }

    return resolveHeadlessEndpoint(
        options.endpoint || (target as HTMLElement).dataset.formieEndpoint,
        DEFAULT_HEADLESS_CLEAR_SUBMISSION_ACTION,
    );
}

function shouldEnableUnloadWarning(form: HTMLFormElement): boolean {
    return parseBooleanDatasetValue(form.dataset.formieUnloadWarning);
}

function markInternalNavigation(form: HTMLFormElement, reason: string): void {
    form.setAttribute('data-formie-internal-navigation', reason);
}

function clearInternalNavigation(form: HTMLFormElement): void {
    form.removeAttribute('data-formie-internal-navigation');
}

function hasInternalNavigation(form: HTMLFormElement): boolean {
    return form.getAttribute('data-formie-internal-navigation') !== null;
}

function urlHasSearchParam(sourceUrl: string | null, param: string): boolean {
    if (!sourceUrl) {
        return false;
    }

    try {
        return new URL(sourceUrl, window.location.origin).searchParams.has(param);
    } catch (_error) {
        return false;
    }
}

function formHasResumeTokenState(form: HTMLFormElement): boolean {
    return urlHasSearchParam(window.location.href, 'resumeToken')
        || urlHasSearchParam(form.getAttribute('action'), 'resumeToken');
}

function parseIntegerDatasetValue(value: string | undefined, fallback = 0): number {
    if (!value) {
        return fallback;
    }

    const parsed = Number.parseInt(value, 10);

    if (!Number.isFinite(parsed)) {
        return fallback;
    }

    return parsed;
}

function getSubmitDelayMs(form: HTMLFormElement): number {
    return Math.max(0, parseIntegerDatasetValue(form.dataset.formieSubmitDelay, DEFAULT_SUBMIT_DELAY_MS));
}

function shouldValidateOnSubmit(form: HTMLFormElement): boolean {
    return parseBooleanDatasetValue(form.dataset.formieValidationOnSubmit);
}

async function waitForSubmitDelay(form: HTMLFormElement): Promise<void> {
    const delay = getSubmitDelayMs(form);

    // Even zero must yield to another task: requestSubmit() is ignored while
    // the browser is still dispatching the original submit event.
    await new Promise((resolve) => {
        window.setTimeout(resolve, delay);
    });
}

function parseJsonAttribute<T>(element: Element | null, attributeName: string): T | null {
    const rawValue = element?.getAttribute(attributeName)?.trim();

    if (!rawValue) {
        return null;
    }

    try {
        return JSON.parse(rawValue) as T;
    } catch (error) {
        if (attributeName === 'data-formie-modules') throw new Error('Invalid browser-module manifest JSON. Update Formie and its browser packages together.');
        console.error(`[formie] Failed to parse ${attributeName}.`, error);
        return null;
    }
}

function getEmbeddedPayload(target: Element, form: HTMLFormElement | null): FormEndpointPayload | null {
    const payloadRoot = form || (target instanceof HTMLFormElement ? target : null);

    if (!payloadRoot) {
        return null;
    }

    // Server-rendered forms carry the same minimal payload shape that endpoint-
    // rendered forms receive, which keeps mount behavior identical in both flows.
    const modules = parseJsonAttribute<FormEndpointPayload['modules']>(payloadRoot, 'data-formie-modules');
    const theme = parseJsonAttribute<FormEndpointPayload['theme']>(payloadRoot, 'data-formie-theme-classes')
        || parseJsonAttribute<FormEndpointPayload['theme']>(payloadRoot, 'data-formie-theme');

    if (!modules && !theme) {
        return null;
    }

    return {
        modules: modules || undefined,
        theme: theme || undefined,
    };
}

function isElementVisible(target: Element): boolean {
    if (!(target instanceof HTMLElement)) {
        return true;
    }

    if (!target.isConnected) {
        return false;
    }

    if (target.hidden || target.closest('[hidden]')) {
        return false;
    }

    const style = window.getComputedStyle(target);
    if (style.display === 'none' || style.visibility === 'hidden') {
        return false;
    }

    return target.getClientRects().length > 0;
}

function isWithinScope(target: Element, scope: ParentNode): boolean {
    if (scope === document) {
        return true;
    }

    if (scope instanceof Element) {
        return scope === target || scope.contains(target);
    }

    return true;
}

function getTargetDebugLabel(target: Element): string {
    const element = target as HTMLElement;
    const id = element.id ? `#${element.id}` : '';
    const handle = element.dataset?.formieHandle ? `[handle="${element.dataset.formieHandle}"]` : '';
    const tag = element.tagName ? element.tagName.toLowerCase() : 'element';
    return `${tag}${id}${handle}`;
}

function applyRefreshTokensToForm(form: HTMLFormElement, refreshTokens: FormEndpointPayload['refreshTokens'] | null | undefined): void {
    if (!refreshTokens) {
        return;
    }

    // Refresh-tokens mutates continuity inputs in place so cached or long-lived
    // forms keep submitting with fresh CSRF/request/captcha state.
    if (refreshTokens.csrf?.param && refreshTokens.csrf?.token) {
        let csrfInput = form.querySelector(`input[name="${refreshTokens.csrf.param}"]`) as HTMLInputElement | null;

        if (csrfInput) {
            csrfInput.value = refreshTokens.csrf.token;
        } else {
            csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = refreshTokens.csrf.param;
            csrfInput.value = refreshTokens.csrf.token;
            csrfInput.setAttribute('autocomplete', 'off');
            // Match server-rendered CSRF inputs so helpers can resolve custom token names.
            csrfInput.setAttribute('data-formie-csrf', '');
            form.prepend(csrfInput);
        }
    }

    if (refreshTokens.requestToken) {
        const requestTokenInput = form.querySelector('input[name="requestToken"]') as HTMLInputElement | null;
        if (requestTokenInput) {
            requestTokenInput.value = refreshTokens.requestToken;
        }
    }

    if (refreshTokens.renderId) {
        const renderIdInput = form.querySelector('input[name="renderId"]') as HTMLInputElement | null;
        if (renderIdInput) {
            renderIdInput.value = refreshTokens.renderId;
        }
    }

    if (refreshTokens.uploadCreateToken) {
        let uploadCreateInput = form.querySelector('input[name="uploadCreateToken"]') as HTMLInputElement | null;

        if (!uploadCreateInput) {
            uploadCreateInput = document.createElement('input');
            uploadCreateInput.type = 'hidden';
            uploadCreateInput.name = 'uploadCreateToken';
            form.append(uploadCreateInput);
        }

        uploadCreateInput.value = refreshTokens.uploadCreateToken;
    }

    if (refreshTokens.captchas && typeof refreshTokens.captchas === 'object') {
        Object.values(refreshTokens.captchas).forEach((captchaEntry) => {
            if (!captchaEntry || typeof captchaEntry !== 'object') {
                return;
            }

            const entry = captchaEntry as { sessionKey?: string; value?: string };
            if (!entry.sessionKey) {
                return;
            }

            const captchaInput = form.querySelector(`input[name="${entry.sessionKey}"]`) as HTMLInputElement | null;
            if (captchaInput && typeof entry.value === 'string') {
                captchaInput.value = entry.value;
            }
        });
    }
}

// Cached markup always says version 0, so a returning visitor's first submit would be refused as a
// conflict with their saved progress. A form rendered with a submission already carries that version.
function applyRefreshedVersion(form: HTMLFormElement, refreshTokens: FormEndpointPayload['refreshTokens']): void {
    if (typeof refreshTokens?.version !== 'number' || form.querySelector('input[name="submissionUid"], input[name="submissionEditToken"]')) {
        return;
    }

    const versionInput = form.querySelector<HTMLInputElement>('input[name="expectedVersion"]');

    if (versionInput) {
        versionInput.value = String(refreshTokens.version);
    }
}

async function ensureHtmlRender(target: Element, options: FormMountOptions): Promise<FormEndpointPayload | null> {
    const mode = normalizeMode(options.mode);
    const transport = normalizeTransport(options.transport);

    if (mode !== 'server-rendered') {
        return null;
    }

    if (options.payload) {
        if (options.payload.html) {
            (target as HTMLElement).innerHTML = options.payload.html;
        }

        return options.payload;
    }


    const hasForm = !!getFormFromTarget(target);
    const formHandle = options.formHandle || (target as HTMLElement).dataset.formieHandle;

    // Server-rendered forms only render here when the host surface is just a mount shell.
    // Pre-rendered forms skip this and continue through the normal mount path.
    if (hasForm || !formHandle) {
        return null;
    }

    const renderOptions = {
        mode,
        endpoint: options.endpoint,
        locale: options.locale,
        siteId: options.siteId,
        theme: options.theme,
        themeConfig: options.themeConfig,
    };
    const endpoint = transport === 'graphql'
        ? resolveGraphqlEndpoint(options, target)
        : resolveHtmlRenderEndpoint(options, target);
    const payload = transport === 'graphql'
        ? await requestGraphqlRender(endpoint, formHandle, renderOptions, options)
        : await requestRender(endpoint, formHandle, {
            ...renderOptions,
            endpoint,
        }, options);

    if (payload?.html) {
        (target as HTMLElement).innerHTML = payload.html;
    }

    return payload;
}

async function refreshTokensAfterSubmitIfNeeded(target: Element, options: FormMountOptions, form: HTMLFormElement): Promise<void> {
    if (options.refreshTokens === false) {
        return;
    }


    const formHandle = options.formHandle || (target as HTMLElement).dataset.formieHandle;
    if (!formHandle) {
        return;
    }

    // Refresh-tokens happens after most submit outcomes so subsequent page moves,
    // retries, or repeated submits reuse fresh request/captcha tokens.
    const endpoint = resolveRefreshTokensEndpoint(options, target);
    const renderIdInput = form.querySelector('input[name="renderId"]') as HTMLInputElement | null;
    const renderId = renderIdInput?.value || undefined;
    const refreshTokens = await requestRefreshTokens(
        endpoint, formHandle, renderId, options,
        form.querySelector<HTMLInputElement>('input[name="requestToken"]')?.value,
        form.querySelector<HTMLInputElement>('input[name="siteId"]')?.value || options.siteId,
    );
    applyRefreshTokensToForm(form, refreshTokens);
    dispatchFormieDomEvent(target, 'formie:refresh-tokens:refreshed', refreshTokens);
}

function bindFormEvents(
    target: Element,
    form: HTMLFormElement,
    options: FormMountOptions,
    bus: EventBus,
    validator: FormieValidator | null,
    unbinds: Array<() => void>,
): void {
    form.dataset.formieRequestProfile = options.profile ?? 'same-origin-browser';
    if (options.profile === 'cross-origin-public') form.dataset.formieSubmitMethod = 'ajax';
    const submitMethod = String(
        form.dataset.formieSubmitMethod || '',
    ).trim().toLowerCase();
    const clearSubmissionEndpoint = resolveClearSubmissionEndpoint(options, target, form);
    let allowNativeSubmit = false;
    const submitButtons = form.querySelectorAll('[data-formie-action]');
    const setPendingAction = (action: FormAction | null) => {
        if (action) {
            // Store the last explicit button action so keyboard submits and synthetic
            // submits still preserve back/save intent when the submitter is absent.
            form.setAttribute('data-formie-pending-action', action);
            return;
        }

        form.removeAttribute('data-formie-pending-action');
    };

    if (shouldEnableUnloadWarning(form)) {
        const unloadWarning = createFormUnloadWarningGuard(form, {
            shouldWarn: () => {
                return !hasInternalNavigation(form);
            },
        });
        const handleSubmitResult = (event: Event): void => {
            if (!(event instanceof CustomEvent)) {
                return;
            }

            const result = event.detail as FormSubmitResult | null;

            if (!result?.ok) {
                return;
            }

            if (result.action === 'save' || result.outcome === 'revised') {
                unloadWarning.scheduleBaselineCapture();
            }
        };
        const handleStateReset = (): void => {
            unloadWarning.scheduleBaselineCapture();
        };

        target.addEventListener('formie:submit:result', handleSubmitResult as EventListener);
        form.addEventListener('formie:state:reset', handleStateReset as EventListener);
        unbinds.push(() => {
            target.removeEventListener('formie:submit:result', handleSubmitResult as EventListener);
            form.removeEventListener('formie:state:reset', handleStateReset as EventListener);
            unloadWarning.destroy();
        });
    }

    submitButtons.forEach((button) => {
        const handler = (event: Event) => {
            const action = (event.currentTarget as HTMLElement).getAttribute('data-formie-action') as FormAction | null;
            const submitAction = form.querySelector('input[name="submitAction"]') as HTMLInputElement | null;

            setPendingAction(action);

            if (action && submitAction) {
                submitAction.value = action;
            }
        };

        button.addEventListener('click', handler);
        unbinds.push(() => {
            button.removeEventListener('click', handler);
        });
    });

    const pageTabLinks = form.querySelectorAll('[data-formie-tab-link]');

    pageTabLinks.forEach((link) => {
        const handler = async(event: Event) => {
            // The server validates forward navigation before selecting the page. Its endpoint only
            // accepts POST, so page-reload forms change page this way too rather than following the link.
            event.preventDefault();

            const currentTarget = event.currentTarget as HTMLAnchorElement | null;
            const nextPageId = currentTarget?.getAttribute('data-formie-page-id');
            const href = currentTarget?.getAttribute('href');

            if (!nextPageId || !href) {
                return;
            }

            dispatchFormieDomEvent(target, 'formie:page:navigate', {
                pageId: nextPageId,
                href,
            });

            if (isReviseForm(form)) {
                handleRevisePageTab(form, nextPageId, validator, shouldValidateOnSubmit(form));
                return;
            }

            try {
                const response = await requestSetPage(href, form, nextPageId);
                if (response.pageId) applyPageState(form, String(response.pageId));
                if (!response.success) {
                    const { form: formErrors = [], ...fieldErrors } = response.errors ?? {};
                    clearSubmitFeedback(form);
                    renderFieldErrors(form, fieldErrors);
                    renderFormErrors(form, formErrors);
                    focusFirstValidationError(form);
                    return;
                }

                clearSubmitFeedback(form);
                scrollToFormTop(form);
                dispatchFormieDomEvent(target, 'formie:page:navigate:after', {
                    pageId: nextPageId,
                    href,
                    response,
                });
            } catch (error) {
                console.error('[formie] Failed to persist page navigation state.', error);
                dispatchFormieDomEvent(target, 'formie:page:navigate:error', {
                    pageId: nextPageId,
                    href,
                    error,
                });
            }
        };

        link.addEventListener('click', handler);
        unbinds.push(() => {
            link.removeEventListener('click', handler);
        });
    });

    if (!hasAutomaticSubmissionState(form)) {
        let requestedClearOnLeave = false;
        const leaveHandler = () => {
            if (requestedClearOnLeave || hasInternalNavigation(form) || formHasResumeTokenState(form)) {
                return;
            }

            requestedClearOnLeave = true;
            clearSubmissionOnUnload(clearSubmissionEndpoint, form);
        };

        window.addEventListener('pagehide', leaveHandler);
        window.addEventListener('beforeunload', leaveHandler);
        unbinds.push(() => {
            window.removeEventListener('pagehide', leaveHandler);
            window.removeEventListener('beforeunload', leaveHandler);
        });
    }

    const submitHandler = async(event: Event) => {
        if (allowNativeSubmit) {
            return;
        }

        const isAjaxSubmit = submitMethod === 'ajax';
        if (!isAjaxSubmit) {
            event.preventDefault();
        } else {
            event.preventDefault();
        }

        // Loading state guards the whole submit pipeline, including async module
        // hooks, so duplicate native submits cannot race each other.
        if (form.getAttribute('data-formie-loading') === 'true') {
            const isInternalResubmit = form.getAttribute('data-formie-internal-resubmit') === 'true';

            if (!isInternalResubmit) {
                return;
            }

            form.removeAttribute('data-formie-internal-resubmit');
        } else {
            form.removeAttribute('data-formie-internal-resubmit');
        }

        const submitEvent = event as SubmitEvent;
        const submitter = submitEvent.submitter as HTMLElement | null;
        const actionFromSubmitter = submitter?.getAttribute('data-formie-action') as FormAction | null;
        const pendingAction = form.getAttribute('data-formie-pending-action') as FormAction | null;

        const submitAction = form.querySelector('input[name="submitAction"]') as HTMLInputElement | null;
        const action = actionFromSubmitter || pendingAction || (submitAction?.value as FormAction) || 'submit';

        if (isReviseForm(form) && handleRevisePageAction(form, action, validator, shouldValidateOnSubmit(form))) {
            setPendingAction(null);
            return;
        }

        let result: FormSubmitResult | null = null;
        let nativeSubmitStarted = false;

        try {
            if (isAjaxSubmit) {
                result = await executeAjaxSubmitFlow({
                    target,
                    form,
                    bus,
                    validator,
                    validateOnSubmit: shouldValidateOnSubmit(form),
                    action,
                    submitter,
                    waitForSubmitDelay,
                    onRefreshTokensAfterSubmit: async() => {
                        await refreshTokensAfterSubmitIfNeeded(target, options, form);
                    },
                    dispatchSubmitResult: (submitResult) => {
                        dispatchFormieDomEvent(target, 'formie:submit:result', submitResult);
                    },
                });

                if (isReviseForm(form) && !result.ok) {
                    showRevisePageWithErrors(form);
                }
            } else {
                clearSubmitFeedback(form);
                setSubmitLoading(form, submitter);
                await waitForSubmitDelay(form);
                result = await runSubmitPipeline(form, action, bus, {
                    validator,
                    validateOnSubmit: shouldValidateOnSubmit(form),
                    preflightOnly: true,
                });

                if (result.ok) {
                    dispatchPageClientEventForSubmit(form, action);
                    allowNativeSubmit = true;
                    markInternalNavigation(form, 'submit');
                    setPendingAction(null);

                    let nativeValidationFailed = false;
                    const nativeInvalidHandler = () => {
                        nativeValidationFailed = true;
                        allowNativeSubmit = false;
                        clearInternalNavigation(form);
                        clearSubmitLoading(form);

                        if (validator && shouldValidateOnSubmit(form)) {
                            const { scope, final } = getValidationScope(form);
                            const validationErrors = validator.submit(final ? form : scope, { final });

                            if (validationErrors.length > 0) {
                                applySubmitResultUi(form, {
                                    ok: false,
                                    stage: 'validate',
                                    code: 'VALIDATION_FAILED',
                                    message: validator.config.errorMessage || 'Validation failed.',
                                    fieldErrors: validator.getFieldErrors(validationErrors),
                                    formErrors: [validator.config.errorMessage || 'Validation failed.'],
                                });
                            }
                        }
                    };

                    stampFormSubmittedAt(form);

                    if (typeof form.requestSubmit === 'function') {
                        // Keep the existing loading/disabled state intact while the
                        // browser performs the final native validation and navigation.
                        // The hidden submitAction already carries the clicked action.
                        form.addEventListener('invalid', nativeInvalidHandler, true);
                        try {
                            form.requestSubmit();
                        } finally {
                            form.removeEventListener('invalid', nativeInvalidHandler, true);
                        }
                    } else {
                        form.submit();
                    }

                    if (nativeValidationFailed) {
                        return;
                    }

                    nativeSubmitStarted = true;
                    return;
                }

                applySubmitResultUi(form, result);

                if (isReviseForm(form)) {
                    showRevisePageWithErrors(form);
                }

                dispatchFormieDomEvent(target, 'formie:submit:result', result);
                clearInternalNavigation(form);
            }
        } catch (error) {
            allowNativeSubmit = false;
            result = {
                ok: false,
                code: 'SUBMIT_ERROR',
                message: error instanceof Error ? error.message : 'Submission failed.',
                formErrors: [error instanceof Error ? error.message : 'Submission failed.'],
            };
            applySubmitResultUi(form, result);
            dispatchFormieDomEvent(target, 'formie:submit:result', result);
            clearInternalNavigation(form);
        } finally {
            setPendingAction(null);
            if (!isAjaxSubmit && !nativeSubmitStarted && !shouldKeepSubmitLoading(result)) {
                clearSubmitLoading(form);
            }
        }
    };

    form.addEventListener('submit', submitHandler);
    unbinds.push(() => {
        form.removeEventListener('submit', submitHandler);
    });

    // A page-reload save rejected by the server renders its errors on whichever page has them.
    if (isReviseForm(form)) {
        showRevisePageWithErrors(form);
    }
}

async function refreshTokensIfNeeded(target: Element, options: FormMountOptions, form: HTMLFormElement | null): Promise<void> {
    if (options.refreshTokens === false) {
        return;
    }

    if (!options.staticCache) {
        return;
    }


    const formHandle = options.formHandle || (target as HTMLElement).dataset.formieHandle;
    const endpoint = resolveRefreshTokensEndpoint(options, target);
    const renderIdInput = form?.querySelector('input[name="renderId"]') as HTMLInputElement | null;
    const renderId = renderIdInput?.value || undefined;

    if (!formHandle) {
        return;
    }

    // Refresh-tokens-before-ready is the cache-safe path: forms can render from SSR/cache
    // and still receive fresh transport tokens before the user submits anything.
    const refreshTokens = await requestRefreshTokens(
        endpoint, formHandle, renderId, options,
        form?.querySelector<HTMLInputElement>('input[name="requestToken"]')?.value,
        form?.querySelector<HTMLInputElement>('input[name="siteId"]')?.value || options.siteId,
        form?.querySelector<HTMLInputElement>('input[name="draftContextToken"]')?.value,
    );

    if (!refreshTokens || !form) {
        return;
    }

    applyRefreshTokensToForm(form, refreshTokens);
    applyRefreshedVersion(form, refreshTokens);

    dispatchFormieDomEvent(target, 'formie:refresh-tokens:after', refreshTokens);
}

export function createFormieClient(): FormieClient {
    const instances = new Map<Element, InternalInstanceState>();
    const moduleRegistry = new ModuleRegistry();
    const pendingVisibilityMounts = new Map<Element, () => void>();
    const pendingUnmounts = new Map<Element, Promise<void>>();
    const stageNames: Array<'prepare' | 'normalize' | 'validate' | 'challenge' | 'payment' | 'send' | 'result'> = [
        'prepare',
        'normalize',
        'validate',
        'challenge',
        'payment',
        'send',
        'result',
    ];

    const unmount = async(target: Element): Promise<void> => {
        const inFlightUnmount = pendingUnmounts.get(target);
        if (inFlightUnmount) {
            await inFlightUnmount;
            return;
        }

        const unmountPromise = (async() => {
        debug.log('Unmount requested.', { target: getTargetDebugLabel(target) });
        const pendingUnmount = pendingVisibilityMounts.get(target);
        if (pendingUnmount) {
            pendingUnmount();
            pendingVisibilityMounts.delete(target);
        }

        const state = instances.get(target);

        if (!state) {
            debug.log('Unmount skipped (no mounted state).', { target: getTargetDebugLabel(target) });
            return;
        }

        dispatchFormieDomEvent(target, 'formie:unmount:before', {
            id: state.instance.id,
        });

        state.unbinds.forEach((unbind) => {
            unbind();
        });
        state.unbinds = [];

        state.validator?.destroy();
        state.validator = null;

        await state.modules.destroy();

        state.bus.clear();
        instances.delete(target);

        dispatchFormieDomEvent(target, 'formie:unmount:after', {
            id: state.instance.id,
        });
        state.unbindEventContext();
        debug.log('Unmount complete.', { id: state.instance.id, target: getTargetDebugLabel(target) });
        })().finally(() => {
            pendingUnmounts.delete(target);
        });

        pendingUnmounts.set(target, unmountPromise);
        await unmountPromise;
    };

    const mount = async(target: Element, options: FormMountOptions): Promise<FormieFormInstance> => {
        debug.log('Mount requested.', {
            target: getTargetDebugLabel(target),
            mode: options.mode,
            autoVisible: options.autoVisible,
        });
        const pendingMount = pendingVisibilityMounts.get(target);
        if (pendingMount) {
            pendingMount();
            pendingVisibilityMounts.delete(target);
        }

        const existing = instances.get(target);

        if (existing) {
            debug.log('Mount skipped (already mounted).', {
                id: existing.instance.id,
                target: getTargetDebugLabel(target),
            });
            return existing.instance;
        }

        const bus = new EventBus();
        const unbinds: Array<() => void> = [];
        const id = (target as HTMLElement)?.id || `formie-${instances.size + 1}`;
        const mergedFromDom = inferOptionsFromElement(target);
        const normalizedOptions: FormMountOptions = {
            ...mergedFromDom,
            ...options,
            mode: normalizeMode(options.mode ?? mergedFromDom.mode),
            transport: normalizeTransport(options.transport ?? mergedFromDom.transport),
        };
        const renderPayload = await ensureHtmlRender(target, normalizedOptions);
        const form = getFormFromTarget(target);

        // Fetched HTML carries the plugin setting on the form, not its mount wrapper.
        if (options.compatibility === undefined && form?.hasAttribute('data-formie-compatibility')) {
            normalizedOptions.compatibility = inferOptionsFromElement(form).compatibility;
        }

        const compatibilityOptions = resolveLegacyCompatibilityOptions(normalizedOptions.compatibility);
        if (form) setFormBrowserRequestOptions(form, normalizedOptions);
        normalizedOptions.staticCache =
            options.staticCache ??
            (form
                ? inferStaticCacheOnLoadFromDataset(form.dataset)
                : inferStaticCacheOnLoadFromDataset((target as HTMLElement).dataset));
        let embeddedPayload: FormEndpointPayload | null;
        try {
            embeddedPayload = getEmbeddedPayload(target, form);
            if (renderPayload?.modules) assertBrowserModuleManifest(renderPayload.modules);
            if (embeddedPayload?.modules) assertBrowserModuleManifest(embeddedPayload.modules);
        } catch (error) {
            // Unknown semantics must not fall back to an unguarded native send.
            if (form) {
                form.addEventListener('submit', (event) => { event.preventDefault(); event.stopImmediatePropagation(); }, true);
                const alert = document.createElement('div');
                alert.setAttribute('role', 'alert');
                alert.textContent = 'This form requires a compatible Formie browser package. Update Formie and its browser packages together.';
                form.prepend(alert);
            }
            throw error;
        }
        const payload = renderPayload || embeddedPayload
            ? {
                ...(renderPayload || {}),
                ...(embeddedPayload || {}),
            }
            : null;
        const themeClassMap = payload?.theme as ThemeClassMap | undefined;
        const stateStore: Record<string, unknown> = {};
        const moduleManifest = payload?.modules ?? { contractVersion: 2, surface: 'server-rendered' as const, entries: [] };
        assertBrowserModuleManifest(moduleManifest);
        debug.log('Resolved mount payload.', {
            target: getTargetDebugLabel(target),
            hasRenderPayload: !!renderPayload,
            hasEmbeddedPayload: !!embeddedPayload,
            moduleCount: moduleManifest.entries.length,
        });
        const resolvedThemeClassMap = registerThemeClassMap(target, themeClassMap, form);

        const validator = form ? new FormieValidator(form, {
            live: parseBooleanDatasetValue(form.dataset.formieValidationOnFocus),
            errorAriaLive: getErrorAriaLivePreference(form),
            errorMessage: form.dataset.formieErrorMessage || '',
            fieldContainerErrorClass: resolvedThemeClassMap.fieldLayoutError || [],
            inputErrorClass: resolvedThemeClassMap.fieldControlError || [],
            messagesClass: resolvedThemeClassMap.fieldErrors || [],
            messageClass: resolvedThemeClassMap.fieldError || [],
        }) : null;

        if (form && validator) {
            const formWithValidationApi = form as FormWithValidationApi;
            formWithValidationApi.formieValidation = validator;
            // Preserve the validator on the form element for browser helpers that
            // only receive DOM references during later submit/result transitions.
            stateStore.validation = validator;

            const validatorDetail = {
                validator,
                addValidator: validator.addValidator.bind(validator),
                removeValidator: validator.removeValidator.bind(validator),
            };

            dispatchFormieDomEvent(form, 'formie:validator:ready', validatorDetail);
            dispatchFormieDomEvent(target, 'formie:validator:ready', validatorDetail);
        }

        if (form) {
            ensureFormStartedAt(form);

            if (renderPayload || normalizedOptions.endpoint || (target as HTMLElement).dataset.formieEndpoint) {
                normalizeServerRenderedUrls(target, form, normalizedOptions);
            }

            if (normalizedOptions.mode === 'server-rendered' && hasServerRenderedValidationErrors(form)) {
                enhanceServerRenderedFieldErrors(form);
                focusFirstValidationError(form);
            }

            syncPageTabErrors(form);
        }

        if (Object.keys(resolvedThemeClassMap).length) {
            dispatchFormieDomEvent(target, 'formie:theme:applied', {
                hasClasses: true,
            });
        }

        // Craft's async CSRF element initializes the session. Let it finish before
        // captcha modules request session-bound tokens, otherwise the concurrent
        // responses can race and replace each other's session cookie.
        if (form?.querySelector('craft-csrf-input')) {
            await waitForElementRemoval('craft-csrf-input', form);
        }

        // Modules run against the mounted DOM surface, not against server payload
        // objects, so the loader resolves real targets before calling setup().
        const modules = await loadModulesFromManifest(moduleManifest, {
            registry: moduleRegistry,
            matchContext: {
                root: target,
                form,
                surface: moduleManifest.surface,
            },
            setupContext: {
                formId: id,
                root: target,
                form,
                target,
                scope: 'form',
                surface: moduleManifest.surface,
                state: stateStore,
                on: (eventName, callback) => {
                    return bus.on(eventName, callback);
                },
                emit: (eventName, payload) => {
                    dispatchFormieDomEvent(target, eventName, payload);
                    return bus.emitSafe(eventName, payload).then((emitReport) => {
                        if (emitReport.failed.length > 0) {
                            debug.warn('Lifecycle listeners failed.', {
                                eventName,
                                failed: emitReport.failed.length,
                            });
                        }
                    });
                },
            },
        });
        debug.log('Module setup complete.', {
            target: getTargetDebugLabel(target),
            moduleInstances: modules.instances.length,
        });

        const instance: FormieFormInstance = {
            id,
            root: target,
            submit: async(action = 'submit') => {
                debug.log('Submit requested.', {
                    id,
                    target: getTargetDebugLabel(target),
                    action,
                });
                if (!form) {
                    return {
                        ok: false,
                        code: 'FORM_NOT_FOUND',
                        message: 'No form element found for mount target.',
                        formErrors: ['No form element found for mount target.'],
                    };
                }

                const submitAction = form.querySelector('input[name="submitAction"]') as HTMLInputElement | null;

                if (submitAction) {
                    submitAction.value = action;
                }

                if (form.getAttribute('data-formie-loading') === 'true') {
                    return {
                        ok: false,
                        code: 'SUBMIT_IN_PROGRESS',
                        message: 'Submission already in progress.',
                        formErrors: [],
                    };
                }

                const fallbackSubmitter = form.querySelector(`[data-formie-action="${action}"]`) as HTMLElement | null;
                const result = await executeAjaxSubmitFlow({
                    id,
                    target,
                    form,
                    bus,
                    validator,
                    validateOnSubmit: shouldValidateOnSubmit(form),
                    action,
                    submitter: fallbackSubmitter,
                    waitForSubmitDelay,
                    onRefreshTokensAfterSubmit: async() => {
                        await refreshTokensAfterSubmitIfNeeded(target, normalizedOptions, form);
                    },
                    dispatchSubmitResult: (submitResult) => {
                        dispatchFormieDomEvent(target, 'formie:submit:result', submitResult);
                    },
                });

                debug.log('Submit completed.', {
                    id,
                    action,
                    ok: result.ok,
                    code: result.code,
                    message: result.message,
                });

                return result;
            },
            destroy: async() => {
                await unmount(target);
            },
            on: (eventName, callback) => {
                return bus.on(eventName, callback);
            },
        };

        const unbindEventContext = bindFormEventInstance(target, form, instance);

        if (form) {
            bindLegacyValidatorCompatibility({
                target,
                form,
                validatorDetail: validator ? {
                    validator,
                    addValidator: validator.addValidator.bind(validator),
                    removeValidator: validator.removeValidator.bind(validator),
                } : null,
                options: compatibilityOptions,
                unbinds,
            });

            bindLegacyDomEventCompatibility({
                target,
                form,
                instance,
                options: compatibilityOptions,
                unbinds,
            });
        }

        if (form) {
            // Module setup has finished, so capture content before any asynchronous
            // token refresh. Provider-owned exclusions handle transport changes.
            bindFormEvents(target, form, normalizedOptions, bus, validator, unbinds);

            if (validator) {
                unbinds.push(bindSubmitReadiness(form, validator, target));
                unbinds.push(bindEnterKeyGuard(form));
            }

            try {
                await refreshTokensIfNeeded(target, normalizedOptions, form);
            } catch (error) {
                // A failed mount must not supply an abandoned instance on retry.
                unbindEventContext();
                throw error;
            }
        }

        stageNames.forEach((stageName) => {
            const beforeDomUnbind = bus.on(`formie:stage:${stageName}:before`, async(payload) => {
                dispatchFormieDomEvent(target, `formie:stage:${stageName}:before`, payload);
            });

            const beforeUnbind = bus.on(`formie:stage:${stageName}:before`, async(payload) => {
                const hookStage = { core: 'prepare', field: 'prepare', address: 'prepare', captcha: 'challenge', payment: 'payment' } as const;
                const stagePayload = payload as Parameters<NonNullable<BrowserModuleInstance['beforeSubmit']>>[0] & { stage: string };

                if (stageName === 'prepare') {
                    try { modules.assertReady(); }
                    catch { stagePayload.abort('A required form feature could not start. Reload the page or contact the site administrator.'); return; }
                }
                for (const moduleInstance of modules.instances) {
                    if (moduleInstance.beforeSubmit && hookStage[moduleInstance.kind ?? 'core'] === stageName) {
                        const { form, action, formData, abort, isAborted, abortReason } = stagePayload;
                        await moduleInstance.beforeSubmit({ form, action, formData, abort, isAborted, abortReason });
                    }
                }
            });

            const afterDomUnbind = bus.on(`formie:stage:${stageName}:after`, async(payload) => {
                dispatchFormieDomEvent(target, `formie:stage:${stageName}:after`, payload);
            });

            unbinds.push(beforeDomUnbind, beforeUnbind, afterDomUnbind);
        });

        const submitBeforeUnbind = bus.on('formie:submit:before', async(payload) => {
            dispatchFormieDomEvent(target, 'formie:submit:before', payload);
        });

        const submitAfterUnbind = bus.on('formie:submit:after', async(payload) => {
            dispatchFormieDomEvent(target, 'formie:submit:after', payload);

            if (!form) return;
            const result = payload as FormSubmitResult;
            if (result.code === 'PREFLIGHT_COMPLETE') return;
            const context = {
                form,
                action: result.action ?? 'submit' as const,
                formData: new FormData(form),
            };
            for (const moduleInstance of modules.instances) await moduleInstance.afterSubmit?.(context, result);
        });

        const submitFinalBeforeUnbind = bus.on('formie:submit:final:before', async(payload) => {
            dispatchFormieDomEvent(target, 'formie:submit:final:before', payload);
        });

        const submitFinalAfterUnbind = bus.on('formie:submit:final:after', async(payload) => {
            dispatchFormieDomEvent(target, 'formie:submit:final:after', payload);
        });

        unbinds.push(
            submitBeforeUnbind,
            submitAfterUnbind,
            submitFinalBeforeUnbind,
            submitFinalAfterUnbind,
        );

        instances.set(target, {
            options: normalizedOptions,
            bus,
            form,
            validator,
            modules,
            unbinds,
            instance,
            unbindEventContext,
        });

        if (form instanceof HTMLFormElement && normalizedOptions.mode === 'server-rendered' && hasServerRenderedValidationErrors(form)) {
            restoreLostValidationFocus(form);
        }

        dispatchFormieDomEvent(target, 'formie:mount:after', {
            id,
            mode: normalizedOptions.mode as FormMode,
            instance,
        });

        if (form instanceof HTMLFormElement) {
            dispatchPendingClientEventsFromForm(form);
        }

        debug.log('Mount complete.', {
            id,
            target: getTargetDebugLabel(target),
            mode: normalizedOptions.mode,
        });

        return instance;
    };

    const mountWhenVisible = (target: Element, options: FormMountOptions): Promise<FormieFormInstance | null> => {
        if (!options.autoVisible || isElementVisible(target) || typeof IntersectionObserver === 'undefined') {
            return mount(target, options);
        }

        if (instances.has(target)) {
            return Promise.resolve(instances.get(target)?.instance || null);
        }

        if (pendingVisibilityMounts.has(target)) {
            debug.log('Mount deferred (already waiting visibility).', {
                target: getTargetDebugLabel(target),
            });
            return Promise.resolve(null);
        }

        // Hidden/modal forms defer all setup until visible so heavy providers and
        // DOM bindings do not initialize against detached or zero-size surfaces.
        const observer = new IntersectionObserver((entries) => {
            const hasVisibleEntry = entries.some((entry) => {
                return entry.target === target && entry.isIntersecting;
            });

            if (!hasVisibleEntry) {
                return;
            }

            observer.disconnect();
            pendingVisibilityMounts.delete(target);
            debug.log('Visibility reached, proceeding mount.', {
                target: getTargetDebugLabel(target),
            });

            void mount(target, {
                ...options,
                autoVisible: false,
            });
        }, {
            threshold: 0.01,
        });

        observer.observe(target);
        pendingVisibilityMounts.set(target, () => {
            observer.disconnect();
        });
        debug.log('Mount deferred until visible.', {
            target: getTargetDebugLabel(target),
        });

        return Promise.resolve(null);
    };

    const update = async(target: Element, options: Partial<FormMountOptions>): Promise<FormieFormInstance> => {
        const state = instances.get(target);

        if (!state) {
            return mount(target, {
                ...inferOptionsFromElement(target),
                ...options,
                mode: options.mode || 'server-rendered',
            });
        }

        state.options = {
            ...state.options,
            ...options,
        };

        const themeClassMap = (
            options.payload?.theme
            || state.options.payload?.theme
            || getEmbeddedPayload(target, state.form)?.theme
        ) as ThemeClassMap | undefined;
        const resolvedThemeClassMap = registerThemeClassMap(target, themeClassMap, state.form);

        if (state.validator) {
            state.validator.config.fieldContainerErrorClass = resolvedThemeClassMap.fieldLayoutError || [];
            state.validator.config.inputErrorClass = resolvedThemeClassMap.fieldControlError || [];
            state.validator.config.messagesClass = resolvedThemeClassMap.fieldErrors || [];
            state.validator.config.messageClass = resolvedThemeClassMap.fieldError || [];
        }

        if (Object.keys(resolvedThemeClassMap).length) {
            dispatchFormieDomEvent(target, 'formie:theme:applied', {
                hasClasses: true,
                reason: 'update',
            });
        }

        return state.instance;
    };

    const getInstance = (target: Element): FormieFormInstance | null => {
        return instances.get(target)?.instance || null;
    };

    const refreshForCache = async(targetOrId: Element | string): Promise<void> => {
        warnCompatibilityOnce(
            'refreshForCache',
            'Global `Formie.refreshForCache()` has been deprecated. Use built-in static-cache token refresh handling instead.',
        );

        let target: Element | null = null;

        if (typeof targetOrId === 'string') {
            const byId = document.getElementById(targetOrId);

            if (byId) {
                target = byId;
            } else {
                target = document.querySelector(`[data-formie-form-id="${targetOrId}"]`);
            }
        } else {
            target = targetOrId;
        }

        if (!target) {
            debug.warn('refreshForCache target not found.', {
                targetOrId,
            });

            return;
        }

        const state = instances.get(target);
        const form = getFormFromTarget(target);
        const options = state?.options || inferOptionsFromElement(target);

        if (!form) {
            debug.warn('refreshForCache found no form element for target.', {
                target: getTargetDebugLabel(target),
            });

            return;
        }

        const formHandle = options.formHandle || (target as HTMLElement).dataset.formieHandle || form.dataset.formieHandle;
        const endpoint = resolveRefreshTokensEndpoint(options, target);
        const renderIdInput = form.querySelector('input[name="renderId"]') as HTMLInputElement | null;
        const renderId = renderIdInput?.value || undefined;

        if (!formHandle) {
            debug.warn('refreshForCache found no form handle for target.', {
                target: getTargetDebugLabel(target),
            });

            return;
        }

        const refreshTokens = await requestRefreshTokens(
            endpoint, formHandle, renderId, options,
            form.querySelector<HTMLInputElement>('input[name="requestToken"]')?.value,
            form.querySelector<HTMLInputElement>('input[name="siteId"]')?.value || options.siteId,
        );

        if (!refreshTokens) {
            return;
        }

        applyRefreshTokensToForm(form, refreshTokens);
        dispatchFormieDomEvent(target, 'formie:refresh-tokens:after', refreshTokens);
    };

    const registerModule = (
        moduleDefinition: BrowserModuleDefinition,
        options?: Parameters<ModuleRegistry['register']>[1],
    ): boolean => {
        return moduleRegistry.register(moduleDefinition, options);
    };

    const unregisterModule = (moduleId: string): void => {
        moduleRegistry.unregister(moduleId);
    };

    const getRegisteredModules = (): BrowserModuleDefinition[] => {
        return moduleRegistry.getAll();
    };

    const scan = async(root?: ParentNode): Promise<FormieFormInstance[]> => {
        const scope = root || document;
        const targets = Array.from(scope.querySelectorAll(ROOT_SELECTORS));
        debug.log('Scan started.', {
            scope: scope === document ? 'document' : scope,
            targetCount: targets.length,
        });
        const results = await Promise.all(targets.map((target) => {
            const options = inferOptionsFromElement(target);
            return mountWhenVisible(target, options);
        }));
        const instances = results.filter((item): item is FormieFormInstance => !!item);
        debug.log('Scan finished.', {
            mountedCount: instances.length,
            deferredCount: targets.length - instances.length,
        });
        return instances;
    };

    const observe = (root?: ParentNode): (() => void) => {
        if (typeof MutationObserver === 'undefined') {
            return () => {};
        }

        const scope = root || document;
        debug.log('Observer started.', {
            scope: scope === document ? 'document' : scope,
        });

        // Observe is the convenience layer for classic DOM-driven pages. It mounts
        // new roots and tears down removed ones so cache swaps and modal inserts do
        // not leak validators, event listeners, or module instances.
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (!(node instanceof Element)) {
                        return;
                    }

                    if (node.matches(ROOT_SELECTORS)) {
                        debug.log('Observer detected new root.', {
                            target: getTargetDebugLabel(node),
                        });
                        void mountWhenVisible(node, inferOptionsFromElement(node));
                    }

                    node.querySelectorAll(ROOT_SELECTORS).forEach((child) => {
                        debug.log('Observer detected new nested root.', {
                            target: getTargetDebugLabel(child),
                        });
                        void mountWhenVisible(child, inferOptionsFromElement(child));
                    });
                });

                mutation.removedNodes.forEach((node) => {
                    if (!(node instanceof Element)) {
                        return;
                    }

                    if (instances.has(node)) {
                        debug.log('Observer detected removed root.', {
                            target: getTargetDebugLabel(node),
                        });
                        void unmount(node);
                    }

                    node.querySelectorAll(ROOT_SELECTORS).forEach((child) => {
                        if (instances.has(child)) {
                            debug.log('Observer detected removed nested root.', {
                                target: getTargetDebugLabel(child),
                            });
                            void unmount(child);
                        }
                    });
                });
            });
        });

        observer.observe(scope, {
            childList: true,
            subtree: true,
        });

        return () => {
            observer.disconnect();
            debug.log('Observer stopped.');

            pendingVisibilityMounts.forEach((cleanup, target) => {
                if (isWithinScope(target, scope)) {
                    cleanup();
                    pendingVisibilityMounts.delete(target);
                }
            });

            const roots: Element[] = [];

            if (scope instanceof Element && scope.matches(ROOT_SELECTORS)) {
                roots.push(scope);
            }

            scope.querySelectorAll(ROOT_SELECTORS).forEach((target) => {
                roots.push(target);
            });

            roots.forEach((target) => {
                if (instances.has(target)) {
                    void unmount(target);
                }
            });
        };
    };

    return {
        mount,
        unmount,
        update,
        getInstance,
        refreshForCache,
        registerModule,
        unregisterModule,
        getRegisteredModules,
        scan,
        observe,
    };
}
