import { browserRequestHeaders, waitForUploadSession, type BrowserRequestOptions } from '@verbb/formie-core';
import Uppy from '@uppy/core';
import XHRUpload from '@uppy/xhr-upload';
import uploadManagerCss from '#theme-css/fields/_upload-manager.css?inline';

import type { BrowserModuleDefinition } from '#contracts/modules';
import { dispatchFieldEvent, releaseFormValidators, retainFormValidators } from '#modules/fields/shared';
import { ensureModuleStyles } from '#modules/styles';
import { getFormStateEventName } from '#utils/event-names';
import { applyFormCsrfToRecord, appendFormCsrfToFormData, getFormCsrfToken } from '#utils/csrf';
import { fieldKeyToInputName } from '#utils/field-references';
import { requestJson } from '#utils/http';
import { createDebug } from '#utils/debug';
import { t as translateMessage } from '#utils/i18n';

const ROOT_SELECTOR = '[data-formie-upload-manager-root]';
const DROPZONE_SELECTOR = '[data-formie-upload-manager]';
const BROWSE_BUTTON_SELECTOR = '[data-formie-upload-manager-browse]';
const BROWSE_INPUT_SELECTOR = '[data-formie-upload-manager-input]';
const STATUS_INPUT_SELECTOR = '[data-formie-upload-manager-status]';
const FILE_LIST_SELECTOR = '[data-formie-upload-manager-list]';
const SORT_CONTROLS_SELECTOR = '[data-formie-upload-manager-sort-controls]';
const SORT_UP_SELECTOR = '[data-formie-upload-manager-sort="up"]';
const SORT_DOWN_SELECTOR = '[data-formie-upload-manager-sort="down"]';
const REMOVE_SELECTOR = '[data-formie-upload-manager-remove]';
const HIDDEN_INPUT_ANCHOR_ATTR = 'data-formie-file-upload-anchor';
const HIDDEN_INPUT_VALUE_ATTR = 'data-formie-file-upload-asset-id';
const HIDDEN_INPUT_TOKEN_ATTR = 'data-formie-file-upload-token';
const HIDDEN_INPUT_ENTRY_ATTR = 'data-formie-file-upload-entry';
const STATUS_PENDING_ATTR = 'data-formie-upload-manager-pending';
const STATUS_FAILED_ATTR = 'data-formie-upload-manager-failed';
const FORM_RESET_EVENT = getFormStateEventName('reset');
const MODULE_ID = 'upload-manager';
const VALIDATOR_SCOPE = 'upload-manager';
const UPLOAD_VALIDATORS = ['uploadManagerPending', 'uploadManagerFailed', 'uploadManagerRequired', 'uploadManagerFileLimit'] as const;
const PENDING_MESSAGE = 'Wait for {label} to finish uploading.';
const FAILED_MESSAGE = 'Remove the files that failed to upload from {label}.';
const UPLOAD_COMPLETE_DISPLAY_MS = 900;
const UPLOAD_TRANSFER_MAX = 95;
const UPLOAD_XHR_TIMEOUT_MS = 120_000;

const debug = createDebug('fields', 'upload-manager');

ensureModuleStyles(MODULE_ID, [uploadManagerCss]);

type UploadManagerOptions = {
    uploadEndpoint?: string;
    deleteEndpoint?: string;
    hydrateEndpoint?: string;
    maxFiles?: number | null;
    minFileSize?: number | null;
    maxFileSize?: number | null;
    accept?: string | null;
    restrictFiles?: boolean;
};

type UploadResponse = {
    success?: boolean;
    assetId?: number;
    filename?: string;
    url?: string | null;
    uploadToken?: string | null;
    deleteToken?: string | null;
    uploadUid?: string | null;
    attachToken?: string | null;
    errors?: Record<string, string[]>;
};

type DeleteResponse = {
    success?: boolean;
};

type HydrateResponse = {
    success?: boolean;
    assets?: Array<{
        assetId?: number;
        filename?: string;
        url?: string | null;
        uploadToken?: string | null;
        deleteToken?: string | null;
        uploadUid?: string | null;
        attachToken?: string | null;
    }>;
};

type ManagedFile = {
    assetId: number | null;
    uploadToken: string | null;
    deleteToken?: string | null;
    uploadUid: string | null;
    attachToken: string | null;
    filename: string;
    uppyFileId: string | null;
    listItem: HTMLElement;
};

type UploadManagerState = {
    field: HTMLElement;
    dropzone: HTMLElement;
    browseInput: HTMLInputElement;
    statusInput: HTMLInputElement | null;
    fileList: HTMLElement;
    anchorInput: HTMLInputElement;
    assetInputName: string;
    uppy: Uppy;
    files: ManagedFile[];
};

function isRecord(value: unknown): value is Record<string, unknown> {
    return !!value && typeof value === 'object' && !Array.isArray(value);
}

function toPositiveInt(value: unknown): number | null {
    const parsed = Number(value);
    return Number.isInteger(parsed) && parsed > 0 ? parsed : null;
}

function toTrimmedString(value: unknown): string {
    return typeof value === 'string' ? value.trim() : '';
}

// Client-rendered forms name a field in a Repeater row or Group by its own handle, so their Upload Manager carries the
// path the server knows it by.
function getFieldHandle(field: HTMLElement): string {
    return field.querySelector('[data-formie-upload-field-handle]')?.getAttribute('data-formie-upload-field-handle')?.trim()
        || field.getAttribute('data-formie-field-handle')?.trim()
        || '';
}

function getFormHandle(form: HTMLFormElement | null): string {
    if (!form) {
        return '';
    }

    const handleInput = form.querySelector('input[name="handle"]');

    if (handleInput instanceof HTMLInputElement && handleInput.value.trim()) {
        return handleInput.value.trim();
    }

    return form.getAttribute('data-formie-handle')?.trim() || '';
}

function getHiddenInputs(field: HTMLElement): HTMLInputElement[] {
    return Array.from(field.querySelectorAll('input[type="hidden"]')).filter((input): input is HTMLInputElement => {
        return input instanceof HTMLInputElement;
    });
}

function getAnchorInput(field: HTMLElement, assetInputName: string): HTMLInputElement {
    const existingAnchor = getHiddenInputs(field).find((hiddenInput) => {
        return hiddenInput.hasAttribute(HIDDEN_INPUT_ANCHOR_ATTR)
            || (hiddenInput.name === assetInputName.replace('[]', '') && hiddenInput.value === '');
    });

    if (existingAnchor) {
        existingAnchor.setAttribute(HIDDEN_INPUT_ANCHOR_ATTR, 'true');
        return existingAnchor;
    }

    const anchor = document.createElement('input');
    anchor.type = 'hidden';
    anchor.name = assetInputName.replace('[]', '');
    anchor.value = '';
    anchor.setAttribute(HIDDEN_INPUT_ANCHOR_ATTR, 'true');
    field.prepend(anchor);

    return anchor;
}

function getUploadedAssetInputs(field: HTMLElement, assetInputName: string): HTMLInputElement[] {
    return getHiddenInputs(field).filter((hiddenInput) => {
        return hiddenInput.hasAttribute(HIDDEN_INPUT_VALUE_ATTR)
            || (hiddenInput.name === assetInputName && hiddenInput.value.trim() !== '');
    });
}

function readAssetIdsFromDom(field: HTMLElement, assetInputName: string): number[] {
    return getUploadedAssetInputs(field, assetInputName).map((input) => {
        return toPositiveInt(input.getAttribute(HIDDEN_INPUT_VALUE_ATTR)) ?? toPositiveInt(input.value);
    }).filter((assetId): assetId is number => {
        return assetId !== null;
    });
}

function readUploadTokensFromDom(field: HTMLElement, assetInputName: string): Record<number, string> {
    const tokens: Record<number, string> = {};

    getUploadedAssetInputs(field, assetInputName).forEach((input) => {
        const assetId = toPositiveInt(input.getAttribute(HIDDEN_INPUT_VALUE_ATTR)) ?? toPositiveInt(input.value);
        const token = input.getAttribute(HIDDEN_INPUT_TOKEN_ATTR)?.trim() || '';

        if (assetId && token) {
            tokens[assetId] = token;
        }
    });

    return tokens;
}

function syncHiddenAssetInputs(
    field: HTMLElement,
    anchorInput: HTMLInputElement,
    assetInputName: string,
    assets: Array<{
        assetId: number;
        uploadToken: string | null;
        uploadUid: string | null;
        attachToken: string | null;
    }>,
): void {
    let insertionPoint: HTMLInputElement = anchorInput;
    const baseName = assetInputName.endsWith('[]') ? assetInputName.slice(0, -2) : assetInputName;

    getHiddenInputs(field).filter((hiddenInput) => {
        return hiddenInput.hasAttribute(HIDDEN_INPUT_ENTRY_ATTR)
            || (hiddenInput.name === assetInputName && hiddenInput.value.trim() !== '');
    }).forEach((hiddenInput) => {
        hiddenInput.remove();
    });

    assets.forEach(({ assetId, uploadToken, uploadUid, attachToken }, index) => {
        const primaryInput = document.createElement('input');
        primaryInput.type = 'hidden';
        primaryInput.setAttribute(HIDDEN_INPUT_ENTRY_ATTR, 'true');
        primaryInput.setAttribute(HIDDEN_INPUT_VALUE_ATTR, String(assetId));

        if (uploadUid && attachToken) {
            primaryInput.name = `${baseName}[${index}][uploadUid]`;
            primaryInput.value = uploadUid;
        } else {
            primaryInput.name = `${baseName}[${index}][assetId]`;
            primaryInput.value = String(assetId);
        }

        if (uploadToken) {
            primaryInput.setAttribute(HIDDEN_INPUT_TOKEN_ATTR, uploadToken);
        }

        insertionPoint.insertAdjacentElement('afterend', primaryInput);
        insertionPoint = primaryInput;

        if (uploadUid && attachToken) {
            const capabilityInput = document.createElement('input');
            capabilityInput.type = 'hidden';
            capabilityInput.name = `${baseName}[${index}][attachToken]`;
            capabilityInput.value = attachToken;
            capabilityInput.setAttribute(HIDDEN_INPUT_ENTRY_ATTR, 'true');
            insertionPoint.insertAdjacentElement('afterend', capabilityInput);
            insertionPoint = capabilityInput;
        }
    });
}

function getUploadContext(form: HTMLFormElement | null, field: HTMLElement, dropzone: HTMLElement) {
    const inputKey = dropzone.getAttribute('data-formie-upload-key')?.trim()
        || dropzone.getAttribute('data-formie-input-id')?.trim()
        || '';

    const context: Record<string, string> = {
        handle: getFormHandle(form),
        fieldHandle: getFieldHandle(field),
        inputKey,
    };

    if (!form) {
        return context;
    }

    const passthroughNames = ['renderId', 'draftContextToken', 'draftContext', 'submissionId', 'siteId', 'submissionEditToken', 'resumeToken', 'submissionUid', 'uploadCreateToken'] as const;

    passthroughNames.forEach((name) => {
        const input = form.querySelector(`input[name="${name}"]`);

        if (input instanceof HTMLInputElement && input.value.trim()) {
            context[name] = input.value.trim();
        }
    });

    // Honour custom Craft csrfTokenName values from the rendered form.
    applyFormCsrfToRecord(context, form);

    return context;
}

function buildHydrateFormData(
    form: HTMLFormElement | null,
    field: HTMLElement,
    assetIds: number[],
    uploadTokens: Record<number, string> = {},
): FormData {
    const body = new FormData();
    const handle = getFormHandle(form);
    const fieldHandle = getFieldHandle(field);

    if (handle) {
        body.append('handle', handle);
    }

    if (fieldHandle) {
        body.append('fieldHandle', fieldHandle);
    }

    const passthroughNames = ['submissionUid', 'resumeToken', 'submissionEditToken', 'siteId', 'renderId', 'draftContext', 'draftContextToken'] as const;

    passthroughNames.forEach((name) => {
        const input = form?.querySelector(`input[name="${name}"]`);

        if (input instanceof HTMLInputElement && input.value.trim()) {
            body.append(name, input.value.trim());
        }
    });

    assetIds.forEach((assetId) => {
        body.append('assetIds[]', String(assetId));

        const token = uploadTokens[assetId];

        if (token) {
            body.append(`uploadTokens[${assetId}]`, token);
        }
    });

    appendFormCsrfToFormData(body, form);

    return body;
}

function parseAcceptTypes(accept: string | null | undefined): string[] | null {
    if (!accept) {
        return null;
    }

    const types = accept.split(',').map((entry) => {
        return entry.trim();
    }).filter(Boolean);

    return types.length ? types : null;
}

function getEndpoint(dropzone: HTMLElement, optionValue: string | undefined, attribute: string, fallback: string): string {
    return optionValue?.trim()
        || dropzone.getAttribute(attribute)?.trim()
        || fallback;
}

function getProgressElements(listItem: HTMLElement): {
    track: HTMLElement | null;
    bar: HTMLElement | null;
    label: HTMLElement | null;
} {
    const progressRoot = listItem.querySelector('[data-formie-upload-manager-progress]');

    if (!(progressRoot instanceof HTMLElement)) {
        return { track: null, bar: null, label: null };
    }

    const track = progressRoot.querySelector('[data-formie-upload-manager-progress-track]');
    const bar = progressRoot.querySelector('[data-formie-upload-manager-progress-bar]');
    const label = progressRoot.querySelector('[data-formie-upload-manager-progress-label]');

    return {
        track: track instanceof HTMLElement ? track : null,
        bar: bar instanceof HTMLElement ? bar : null,
        label: label instanceof HTMLElement ? label : null,
    };
}

function setIndeterminateUploadProgress(
    listItem: HTMLElement,
    labelText: string,
    phase: 'preparing' | 'uploading' | 'processing' | 'retrying' = 'uploading',
): void {
    const { track, bar, label } = getProgressElements(listItem);

    listItem.classList.add('is-uploading');
    listItem.classList.remove('is-upload-complete', 'is-complete', 'is-processing', 'is-preparing');

    if (phase === 'processing') {
        listItem.classList.add('is-processing');
    } else if (phase === 'preparing') {
        listItem.classList.add('is-preparing');
    }

    if (track) {
        track.setAttribute('data-indeterminate', 'true');
    }

    if (bar) {
        bar.style.removeProperty('width');
        bar.setAttribute('data-progress', phase);
    }

    if (label) {
        label.textContent = labelText;
    }
}

function setUploadProgress(listItem: HTMLElement, percent: number, labelText?: string): void {
    const { track, bar, label } = getProgressElements(listItem);
    const clamped = Math.max(0, Math.min(UPLOAD_TRANSFER_MAX, Math.round(percent)));

    listItem.classList.add('is-uploading');
    listItem.classList.remove('is-upload-complete', 'is-complete', 'is-processing', 'is-preparing');

    if (track) {
        track.setAttribute('data-indeterminate', 'false');
    }

    if (bar) {
        bar.style.width = `${clamped}%`;
        bar.setAttribute('data-progress', String(clamped));
    }

    if (label) {
        if (labelText) {
            label.textContent = labelText;
        } else if (clamped > 0) {
            label.textContent = translateMessage('Uploading… {percent}%', { percent: clamped });
        } else {
            label.textContent = translateMessage('Uploading…');
        }
    }
}

function applyUploadTransferProgress(
    listItem: HTMLElement,
    rawPercent: number,
    options: { loaded?: number; total?: number } = {},
): void {
    const { loaded = 0, total = 0 } = options;
    const bytesSent = total > 0 ? loaded >= total : rawPercent >= 100;

    if (bytesSent || rawPercent >= 100) {
        setIndeterminateUploadProgress(listItem, translateMessage('Processing…'), 'processing');
        return;
    }

    if (rawPercent <= 0 && loaded <= 0) {
        setIndeterminateUploadProgress(listItem, translateMessage('Uploading…'), 'uploading');
        return;
    }

    const displayPercent = Math.min(
        UPLOAD_TRANSFER_MAX,
        Math.max(1, Math.round(rawPercent)),
    );

    setUploadProgress(
        listItem,
        displayPercent,
        translateMessage('Uploading… {percent}%', { percent: displayPercent }),
    );
}

function parseUploadErrorMessage(response: unknown, error: unknown): string {
    if (response instanceof XMLHttpRequest && response.responseText) {
        try {
            const body = JSON.parse(response.responseText) as {
                message?: string;
                errors?: Record<string, string[]>;
            };

            if (body.message) {
                return body.message;
            }

            if (body.errors) {
                const firstError = Object.values(body.errors).flat().find(Boolean);

                if (firstError) {
                    return firstError;
                }
            }
        } catch {
            // Fall through to generic messaging.
        }
    }

    if (error instanceof Error && error.message) {
        return error.message;
    }

    return translateMessage('Upload failed.');
}

function shouldRetryUpload(xhr: XMLHttpRequest): boolean {
    if (xhr.status === 0) {
        return true;
    }

    return xhr.status >= 500;
}

function markUploadComplete(listItem: HTMLElement): void {
    const { track, bar, label } = getProgressElements(listItem);

    listItem.classList.add('is-uploading', 'is-upload-complete');
    listItem.classList.remove('is-complete', 'is-processing', 'is-preparing');

    if (track) {
        track.setAttribute('data-indeterminate', 'false');
    }

    if (bar) {
        bar.style.width = '100%';
        bar.setAttribute('data-progress', '100');
    }

    if (label) {
        label.textContent = translateMessage('Complete');
    }

    window.setTimeout(() => {
        listItem.classList.add('is-complete');
        listItem.classList.remove('is-uploading', 'is-upload-complete');
    }, UPLOAD_COMPLETE_DISPLAY_MS);
}

function markUploadFailed(listItem: HTMLElement): void {
    const { track, bar, label } = getProgressElements(listItem);

    listItem.classList.add('is-error');
    listItem.classList.remove('is-uploading', 'is-upload-complete', 'is-processing', 'is-preparing');
    track?.setAttribute('data-indeterminate', 'false');
    bar?.setAttribute('data-progress', 'error');

    if (label) {
        label.textContent = translateMessage('Upload failed');
    }
}

// Every row has the same buttons, so their accessible names include the file to tell them apart for screen readers.
function createSortButton(direction: 'up' | 'down', filename: string): HTMLButtonElement {
    const label = direction === 'up' ? translateMessage('Move file up') : translateMessage('Move file down');
    const name = direction === 'up' ? translateMessage('Move {name} up', { name: filename }) : translateMessage('Move {name} down', { name: filename });
    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'formie-upload-manager-sort-button';
    button.setAttribute('data-formie-upload-manager-sort', direction);
    button.setAttribute('data-formie-icon', direction === 'up' ? 'arrow-up' : 'arrow-down');
    button.setAttribute('aria-label', name);
    button.setAttribute('title', label);
    button.textContent = label;

    return button;
}

function createListItem(field: HTMLElement, filename: string): {
    listItem: HTMLElement;
    filenameEl: HTMLElement;
    errorEl: HTMLElement;
    removeButton: HTMLButtonElement;
    sortUpButton: HTMLButtonElement;
    sortDownButton: HTMLButtonElement;
} {
    const listItem = document.createElement('li');
    listItem.className = 'formie-upload-manager-item';
    listItem.setAttribute('data-formie-upload-manager-item', 'true');

    const filenameEl = document.createElement('span');
    filenameEl.className = 'formie-upload-manager-filename';
    filenameEl.setAttribute('data-formie-upload-manager-filename', 'true');
    filenameEl.textContent = filename;

    const progressRoot = document.createElement('div');
    progressRoot.className = 'formie-upload-manager-progress';
    progressRoot.setAttribute('data-formie-upload-manager-progress', 'true');
    progressRoot.setAttribute('aria-live', 'polite');

    const progressTrack = document.createElement('div');
    progressTrack.className = 'formie-upload-manager-progress-track';
    progressTrack.setAttribute('data-formie-upload-manager-progress-track', 'true');
    progressTrack.setAttribute('data-indeterminate', 'true');

    const progressBar = document.createElement('div');
    progressBar.className = 'formie-upload-manager-progress-bar';
    progressBar.setAttribute('data-formie-upload-manager-progress-bar', 'true');
    progressBar.setAttribute('data-progress', '0');
    progressBar.style.width = '0%';

    const progressLabel = document.createElement('span');
    progressLabel.className = 'formie-upload-manager-progress-label';
    progressLabel.setAttribute('data-formie-upload-manager-progress-label', 'true');
    progressLabel.textContent = translateMessage('Preparing…');

    progressTrack.append(progressBar);
    progressRoot.append(progressTrack, progressLabel);

    const sortControls = document.createElement('div');
    sortControls.className = 'formie-upload-manager-sort-controls';
    sortControls.setAttribute('data-formie-upload-manager-sort-controls', 'true');
    sortControls.hidden = true;

    const sortUpButton = createSortButton('up', filename);
    const sortDownButton = createSortButton('down', filename);
    sortControls.append(sortUpButton, sortDownButton);

    const actionsRoot = document.createElement('div');
    actionsRoot.className = 'formie-upload-manager-actions';
    actionsRoot.setAttribute('data-formie-upload-manager-actions', 'true');

    const removeButton = document.createElement('button');
    removeButton.type = 'button';
    removeButton.className = 'formie-upload-manager-action-button formie-upload-manager-remove-button';
    removeButton.setAttribute('data-formie-upload-manager-remove', 'true');
    removeButton.setAttribute('aria-label', translateMessage('Remove {name}', { name: filename }));
    removeButton.setAttribute('title', translateMessage('Remove file'));
    removeButton.setAttribute('data-formie-icon', 'close');
    removeButton.textContent = translateMessage('Remove');

    actionsRoot.append(sortControls, removeButton);

    const errorEl = document.createElement('span');
    errorEl.className = 'formie-upload-manager-error';
    errorEl.setAttribute('data-formie-upload-manager-error', 'true');
    errorEl.hidden = true;

    listItem.append(filenameEl, progressRoot, actionsRoot, errorEl);
    setIndeterminateUploadProgress(listItem, translateMessage('Preparing…'), 'preparing');

    return {
        listItem,
        filenameEl,
        errorEl,
        removeButton,
        sortUpButton,
        sortDownButton,
    };
}

function getAssetInputName(field: HTMLElement): string {
    // Prefer the template anchor name — nested Group/Repeater fields use
    // `fields[group][upload][]`, not a dotted `fields[group.upload][]`.
    const anchorInput = getHiddenInputs(field).find((input) => {
        return input.hasAttribute(HIDDEN_INPUT_ANCHOR_ATTR);
    });

    if (anchorInput?.name) {
        return anchorInput.name.endsWith('[]') ? anchorInput.name : `${anchorInput.name}[]`;
    }

    const fieldHandle = getFieldHandle(field);
    const inputName = fieldHandle ? fieldKeyToInputName(fieldHandle) : '';

    return inputName ? `${inputName}[]` : 'fields[fileUpload][]';
}

function countManagedAssets(state: UploadManagerState): number {
    return state.files.filter((file) => {
        return file.assetId !== null;
    }).length;
}

function hasPendingUploads(state: UploadManagerState): boolean {
    return state.files.some((file) => {
        return file.assetId === null && !file.listItem.classList.contains('is-error');
    });
}

// A file that failed to upload stays in the list until it's removed, so the form isn't sent without it.
function hasFailedUploads(state: UploadManagerState): boolean {
    return state.files.some((file) => {
        return file.assetId === null && file.listItem.classList.contains('is-error');
    });
}

function syncStatusInput(state: UploadManagerState): void {
    const { statusInput } = state;

    if (!statusInput) {
        return;
    }

    const pending = hasPendingUploads(state);
    const failed = hasFailedUploads(state);
    const value = pending ? 'uploading' : (countManagedAssets(state) ? 'uploaded' : '');

    if (statusInput.value === value && statusInput.hasAttribute(STATUS_PENDING_ATTR) === pending && statusInput.hasAttribute(STATUS_FAILED_ATTR) === failed) {
        return;
    }

    statusInput.value = value;
    statusInput.toggleAttribute(STATUS_PENDING_ATTR, pending);
    statusInput.toggleAttribute(STATUS_FAILED_ATTR, failed);

    // Lets live validation clear a shown error, and submit readiness update, as uploads start and finish.
    statusInput.dispatchEvent(new Event('input', { bubbles: true }));
}

function syncUploadedAssetsEvent(state: UploadManagerState): void {
    const assets = state.files
        .filter((file): file is ManagedFile & { assetId: number } => {
            return file.assetId !== null;
        })
        .map((file) => {
            return {
                assetId: file.assetId,
                uploadToken: file.uploadToken,
                uploadUid: file.uploadUid,
                attachToken: file.attachToken,
                filename: file.filename,
            };
        });

    syncHiddenAssetInputs(state.field, state.anchorInput, state.assetInputName, assets);
    syncStatusInput(state);

    dispatchFieldEvent(state.field, 'file-upload', 'uploaded-assets-sync', {
        assets: assets.map(({ assetId, filename }) => {
            return {
                assetId,
                filename,
            };
        }),
    });
}

function registerValidators(form: HTMLFormElement | null): void {
    retainFormValidators(form, VALIDATOR_SCOPE, (validator) => {
        validator.addValidator('uploadManagerPending', ({ input }) => {
            return !input.matches(STATUS_INPUT_SELECTOR) || !input.hasAttribute(STATUS_PENDING_ATTR);
        }, ({ label, t }) => {
            return t(PENDING_MESSAGE, { label });
        });

        validator.addValidator('uploadManagerFailed', ({ input }) => {
            return !input.matches(STATUS_INPUT_SELECTOR) || input.hasAttribute(STATUS_PENDING_ATTR) || !input.hasAttribute(STATUS_FAILED_ATTR);
        }, ({ label, t }) => {
            return t(FAILED_MESSAGE, { label });
        });

        validator.addValidator('uploadManagerRequired', ({ input }) => {
            if (!input.matches(STATUS_INPUT_SELECTOR) || input.hasAttribute(STATUS_PENDING_ATTR) || input.hasAttribute(STATUS_FAILED_ATTR)) {
                return true;
            }

            const field = input.closest('[data-formie-field-handle]');

            if (!(field instanceof HTMLElement)) {
                return true;
            }

            if (input.getAttribute('data-formie-validation-required') !== 'true') {
                return true;
            }

            return readAssetIdsFromDom(field, getAssetInputName(field)).length > 0;
        }, ({ input, label, t }) => {
            return input.getAttribute('data-formie-required-message')
                ?? t('{label} cannot be blank.', { label });
        });

        validator.addValidator('uploadManagerFileLimit', ({ input }) => {
            if (!input.matches(STATUS_INPUT_SELECTOR)) {
                return true;
            }

            const field = input.closest('[data-formie-field-handle]');

            if (!(field instanceof HTMLElement)) {
                return true;
            }

            const dropzone = field.querySelector(DROPZONE_SELECTOR);

            if (!(dropzone instanceof HTMLElement)) {
                return true;
            }

            const limit = parseInt(dropzone.getAttribute('data-formie-file-limit') || '', 10);

            if (!limit) {
                return true;
            }

            return readAssetIdsFromDom(field, getAssetInputName(field)).length <= limit;
        }, ({ input, t }) => {
            const field = input.closest('[data-formie-field-handle]');
            const dropzone = field?.querySelector(DROPZONE_SELECTOR);

            return dropzone?.getAttribute('data-formie-validation-max-files-message')
                ?? t('Choose up to {files} files.', {
                    files: dropzone?.getAttribute('data-formie-file-limit') || '',
                });
        });
    });
}

// Client-rendered forms have no browser validator, so their submit checks the same states here. Fields that aren't shown,
// such as ones hidden by conditions, don't stop it.
function uploadSubmitBlocker(root: ParentNode): string | null {
    for (const input of Array.from(root.querySelectorAll<HTMLInputElement>(STATUS_INPUT_SELECTOR))) {
        const pending = input.hasAttribute(STATUS_PENDING_ATTR);

        if (!pending && !input.hasAttribute(STATUS_FAILED_ATTR)) {
            continue;
        }

        const field = input.closest<HTMLElement>('[data-formie-field-handle]');

        if (field && field.getClientRects().length === 0) {
            continue;
        }

        const labelElement = field?.querySelector('[data-formie-field-label]') ?? field?.querySelector('label, legend');
        const label = labelElement?.childNodes[0]?.textContent?.trim() || labelElement?.textContent?.trim() || field?.getAttribute('data-formie-field-handle') || '';

        return translateMessage(pending ? PENDING_MESSAGE : FAILED_MESSAGE, { label });
    }

    return null;
}

function unregisterValidators(form: HTMLFormElement | null): void {
    releaseFormValidators(form, VALIDATOR_SCOPE, UPLOAD_VALIDATORS);
}

function resolveFormElement(form: HTMLFormElement | null, field: HTMLElement): HTMLFormElement | null {
    if (form instanceof HTMLFormElement) {
        return form;
    }

    const closestForm = field.closest('form');

    return closestForm instanceof HTMLFormElement ? closestForm : null;
}

function bindUploadManagerField(field: HTMLElement, form: HTMLFormElement | null, options: UploadManagerOptions): () => void {
    const root = field.querySelector(ROOT_SELECTOR);

    if (!(root instanceof HTMLElement)) {
        return () => { };
    }

    const dropzone = root.querySelector(DROPZONE_SELECTOR);

    if (!(dropzone instanceof HTMLElement)) {
        return () => { };
    }

    const browseInput = root.querySelector(BROWSE_INPUT_SELECTOR);
    const browseButton = root.querySelector(BROWSE_BUTTON_SELECTOR);
    const fileList = root.querySelector(FILE_LIST_SELECTOR);
    const statusInput = root.querySelector(STATUS_INPUT_SELECTOR);

    if (!(browseInput instanceof HTMLInputElement) || !(fileList instanceof HTMLElement)) {
        return () => { };
    }

    const resolvedForm = resolveFormElement(form, field);
    const resolvedStatusInput = statusInput instanceof HTMLInputElement ? statusInput : null;

    const assetInputName = getAssetInputName(field);
    const anchorInput = getAnchorInput(field, assetInputName);
    const uploadEndpoint = getEndpoint(dropzone, options.uploadEndpoint, 'data-formie-file-upload-upload-endpoint', '/actions/formie/file-upload/upload');
    const deleteEndpoint = getEndpoint(dropzone, options.deleteEndpoint, 'data-formie-file-upload-delete-endpoint', '/actions/formie/file-upload/delete');
    const hydrateEndpoint = getEndpoint(dropzone, options.hydrateEndpoint, 'data-formie-file-upload-hydrate-endpoint', '/actions/formie/file-upload/hydrate');
    const maxFiles = options.maxFiles ?? toPositiveInt(dropzone.getAttribute('data-formie-file-limit'));
    const maxFileSize = options.maxFileSize ?? parseFloat(dropzone.getAttribute('data-formie-size-max-limit') || '');
    const minFileSize = options.minFileSize ?? parseFloat(dropzone.getAttribute('data-formie-size-min-limit') || '');
    const accept = options.accept ?? dropzone.getAttribute('accept') ?? browseInput.accept;
    const allowedFileTypes = parseAcceptTypes(accept);

    const restrictions: {
        maxNumberOfFiles?: number;
        maxFileSize?: number;
        minFileSize?: number;
        allowedFileTypes?: string[] | null;
    } = {};

    // Uppy's messages are shown as they are, so they come from Formie's translations. Uppy fills in the `%{...}` values
    // itself. Its size messages use 1024-based units labelled MB, so they show the field's configured (decimal) MB value.
    const strings: Record<string, string> = {
        failedToUpload: translateMessage('Failed to upload {file}', { file: '%{file}' }),
        youCanOnlyUploadFileTypes: translateMessage('You can only upload: {types}', { types: '%{types}' }),
        noDuplicates: translateMessage('“{file}” has already been added.', { file: '%{fileName}' }),
    };

    if (maxFiles) {
        restrictions.maxNumberOfFiles = maxFiles;
        strings.youCanOnlyUploadX = translateMessage('You can only upload {count, plural, one{# file} other{# files}}', { count: maxFiles });
    }

    if (maxFileSize) {
        restrictions.maxFileSize = maxFileSize * 1000 * 1000;
        strings.exceedsSize = translateMessage('{file} exceeds maximum allowed size of {size} MB', { file: '%{file}', size: maxFileSize });
    }

    if (minFileSize) {
        restrictions.minFileSize = minFileSize * 1000 * 1000;
        strings.inferiorSize = translateMessage('This file is smaller than the allowed size of {size} MB', { size: minFileSize });
    }

    if (allowedFileTypes) {
        restrictions.allowedFileTypes = allowedFileTypes;
    }

    // Names of the files in the current selection that didn't fit under the field's limit.
    let filesOverLimit: string[] = [];

    // Uppy refuses a whole selection that takes the field over its limit, so each file is checked against the places left
    // and only the ones past it are left out. Files already on the field from an earlier render aren't in Uppy's state.
    const onBeforeFileAdded = (file: { id: string; name?: string }, files: Record<string, { isGhost?: boolean }>): boolean => {
        // Uppy's own duplicate check only runs when this returns false.
        if (Object.prototype.hasOwnProperty.call(files, file.id)) {
            return false;
        }

        if (maxFiles && countListedFiles(files) >= maxFiles) {
            filesOverLimit.push(file.name || 'Upload');

            return false;
        }

        return true;
    };

    const uppy = new Uppy({
        autoProceed: true,
        restrictions,
        onBeforeFileAdded,
        // Uppy's types require a pluralize rule with any locale, so this repeats its English one.
        locale: { strings, pluralize: (count: number) => (count === 1 ? 0 : 1) },
    });

    const selectionError = document.createElement('div');
    selectionError.className = 'formie-upload-manager-error';
    selectionError.setAttribute('role', 'alert');
    selectionError.hidden = true;
    root.append(selectionError);

    // Uppy stores restriction messages for UI plugins; this custom UI must render them.
    uppy.on('info-visible', () => {
        const messages = uppy.getState().info.filter((info) => info.type === 'error');

        if (messages.length) {
            selectionError.textContent = [...new Set(messages.map((info) => info.message))].join(' ');
            selectionError.hidden = false;
        }
    });

    const clearSelectionError = () => {
        selectionError.textContent = '';
        selectionError.hidden = true;
    };

    // Resolve once for Uppy's allow-list; per-request meta/header refresh
    // still re-reads the live form token (including custom csrfTokenName).
    const initialCsrf = getFormCsrfToken(resolvedForm);

    uppy.use(XHRUpload, {
        endpoint: uploadEndpoint,
        fieldName: 'file',
        formData: true,
        withCredentials: resolvedForm?.dataset.formieRequestProfile !== 'cross-origin-public',
        timeout: UPLOAD_XHR_TIMEOUT_MS,
        shouldRetry: shouldRetryUpload,
        headers: {
            Accept: 'application/json',
        },
        allowedMetaFields: [
            'handle',
            'fieldHandle',
            'inputKey',
            'renderId',
            'draftContextToken',
            'draftContext',
            'submissionId',
            'siteId',
            'submissionEditToken',
            'resumeToken',
            'uploadCreateToken',
            ...(initialCsrf ? [initialCsrf.name] : []),
        ],
        getResponseData(xhr) {
            try {
                return JSON.parse(xhr.responseText) as UploadResponse;
            } catch {
                return {};
            }
        },
        async onBeforeRequest(xhr, _retryCount, files) {
            const profile = resolvedForm?.dataset.formieRequestProfile as BrowserRequestOptions['profile'];

            // Uppy sends a batch of files at once. Hold this one until the visitor has a session, or each upload starts its
            // own and the submit refuses the files staged under the sessions the browser didn't keep.
            const finished = await waitForUploadSession({ profile });

            // Removing a file while it waited aborts its request, but a request aborted before it was sent stays open, and Uppy
            // still sends it after this returns. Its send is replaced, so the removed file isn't uploaded, and it gives up its turn.
            if (files.some((file) => !uppy.getFile(file.id))) {
                xhr.send = () => {};
                finished(false);

                return;
            }

            xhr.addEventListener('loadend', () => finished(xhr.status >= 200 && xhr.status < 300), { once: true });
            browserRequestHeaders(uploadEndpoint, { profile }).forEach((value, name) => xhr.setRequestHeader(name, value));
            // Header works regardless of csrfTokenName / allowedMetaFields.
            const csrf = getFormCsrfToken(resolvedForm);

            if (csrf) {
                xhr.setRequestHeader('X-CSRF-Token', csrf.value);
            }

            const uppyFile = files[0];

            if (!uppyFile?.id || !uppyFile.size) {
                return;
            }

            // Uppy XHRUpload ignores upload progress unless `lengthComputable` is true.
            // Multipart FormData uploads often report `lengthComputable: false`, so we
            // estimate from bytes sent vs file size to keep the bar moving during upload.
            xhr.upload.addEventListener('progress', (event: ProgressEvent) => {
                const managedFile = getManagedFileByUppyId(uppyFile.id);

                if (!managedFile) {
                    return;
                }

                let percent = 0;

                if (event.lengthComputable && event.total > 0) {
                    percent = Math.round((event.loaded / event.total) * 100);
                } else if (event.loaded > 0 && uppyFile.size) {
                    percent = Math.min(100, Math.round((event.loaded / uppyFile.size) * 100));
                }

                applyUploadTransferProgress(managedFile.listItem, percent, {
                    loaded: event.loaded,
                    total: event.lengthComputable ? event.total : (uppyFile.size ?? undefined),
                });
            });
        },
    });

    const state: UploadManagerState = {
        field,
        dropzone,
        browseInput,
        statusInput: resolvedStatusInput,
        fileList,
        anchorInput,
        assetInputName,
        uppy,
        files: [],
    };
    const listeners = new AbortController();
    let hydrationToken = 0;

    const countListedFiles = (uppyFiles: Record<string, { isGhost?: boolean }>): number => {
        const hydratedCount = state.files.filter((managedFile) => managedFile.uppyFileId === null).length;

        return Object.values(uppyFiles).filter((uppyFile) => !uppyFile.isGhost).length + hydratedCount;
    };

    const isFull = (): boolean => {
        return !!maxFiles && countListedFiles(uppy.getState().files) >= maxFiles;
    };

    // A full field can't take another file, so Browse is marked unavailable rather than opening the file chooser. It stays
    // focusable (aria-disabled, not disabled), because focus is often on it when the last file fills the field.
    const syncBrowseButton = () => {
        const full = isFull();
        dropzone.classList.toggle('formie-upload-manager-dropzone-full', full);

        if (!(browseButton instanceof HTMLElement)) {
            return;
        }

        if (full) {
            browseButton.setAttribute('aria-disabled', 'true');
        } else {
            browseButton.removeAttribute('aria-disabled');
        }
    };

    const remainingUploadCapacity = (): number | null => {
        if (!maxFiles) {
            return null;
        }

        return Math.max(0, maxFiles - countManagedAssets(state));
    };

    const setDropzoneActive = (active: boolean) => {
        dropzone.classList.toggle('formie-upload-manager-dropzone-active', active);
    };

    const isSortableManagedFile = (managedFile: ManagedFile): boolean => {
        return managedFile.assetId !== null
            && !managedFile.listItem.classList.contains('is-error');
    };

    const syncSortControls = () => {
        const showSort = state.files.length >= 2;

        state.files.forEach((managedFile, index) => {
            const sortControls = managedFile.listItem.querySelector(SORT_CONTROLS_SELECTOR);
            const sortUpButton = managedFile.listItem.querySelector(SORT_UP_SELECTOR);
            const sortDownButton = managedFile.listItem.querySelector(SORT_DOWN_SELECTOR);

            if (!(sortControls instanceof HTMLElement)) {
                return;
            }

            const canSort = showSort && isSortableManagedFile(managedFile);
            sortControls.hidden = !canSort;

            if (sortUpButton instanceof HTMLButtonElement) {
                sortUpButton.disabled = !canSort || index === 0;
            }

            if (sortDownButton instanceof HTMLButtonElement) {
                sortDownButton.disabled = !canSort || index >= state.files.length - 1;
            }
        });

        // Every change to the list comes through here.
        syncBrowseButton();
    };

    const moveManagedFile = (managedFile: ManagedFile, direction: -1 | 1) => {
        const index = state.files.indexOf(managedFile);
        const targetIndex = index + direction;

        if (index < 0 || targetIndex < 0 || targetIndex >= state.files.length) {
            return;
        }

        const targetFile = state.files[targetIndex];
        state.files[index] = targetFile;
        state.files[targetIndex] = managedFile;

        // Moving a row takes focus with it, so a keyboard user's focus is put back on the moved file's button.
        const focused = managedFile.listItem.contains(document.activeElement) ? document.activeElement : null;

        // Keep the visible rows in the same order as the controls and submitted assets.
        if (direction === -1) {
            targetFile.listItem.before(managedFile.listItem);
        } else {
            targetFile.listItem.after(managedFile.listItem);
        }

        syncUploadedAssetsEvent(state);
        syncSortControls();

        if (focused instanceof HTMLButtonElement) {
            // At the top or bottom of the list that button is now disabled, so focus goes to the other direction's.
            const other = managedFile.listItem.querySelector(direction === -1 ? SORT_DOWN_SELECTOR : SORT_UP_SELECTOR);
            (focused.disabled && other instanceof HTMLElement ? other : focused).focus();
        }

        dispatchFieldEvent(state.field, 'file-upload', 'uploaded-assets-reordered', {
            assets: state.files.filter((file) => {
                return file.assetId !== null;
            }).map((file) => {
                return {
                    assetId: file.assetId as number,
                    filename: file.filename,
                };
            }),
        });
    };

    const registerManagedFile = (
        managedFile: ManagedFile,
        removeButton: HTMLButtonElement,
        sortUpButton: HTMLButtonElement,
        sortDownButton: HTMLButtonElement,
    ) => {
        removeButton.addEventListener('click', () => {
            void removeManagedFile(managedFile);
        });

        sortUpButton.addEventListener('click', () => {
            moveManagedFile(managedFile, -1);
        });

        sortDownButton.addEventListener('click', () => {
            moveManagedFile(managedFile, 1);
        });
    };

    const removeManagedFile = async(managedFile: ManagedFile) => {
        if (managedFile.uppyFileId) {
            uppy.removeFile(managedFile.uppyFileId);
        }

        // Only staged files have a deletion capability. Already-attached files
        // are removed from the form's selection without deleting the saved asset.
        if (managedFile.assetId && managedFile.deleteToken) {
            const body = new FormData();
            const context = getUploadContext(resolvedForm, field, dropzone);

            Object.entries(context).forEach(([key, value]) => {
                body.append(key, value);
            });

            body.append('assetId', String(managedFile.assetId));

            body.append('uploadToken', managedFile.deleteToken);

            try {
                await requestJson<DeleteResponse>(deleteEndpoint, {
                    profile: resolvedForm?.dataset.formieRequestProfile as BrowserRequestOptions['profile'],
                    method: 'POST',
                    body,
                });
            } catch (error) {
                debug.warn('Failed to delete uploaded asset.', { assetId: managedFile.assetId, error });
            }
        }

        // Removing a row takes focus with it, so a keyboard user carries on from the next file, the previous one or Browse.
        const index = state.files.indexOf(managedFile);
        const hadFocus = managedFile.listItem.contains(document.activeElement);

        managedFile.listItem.remove();
        state.files = state.files.filter((file) => {
            return file !== managedFile;
        });
        syncUploadedAssetsEvent(state);
        syncSortControls();

        if (hadFocus) {
            const neighbour = state.files[index] ?? state.files[index - 1];
            const target = neighbour?.listItem.querySelector(REMOVE_SELECTOR) ?? browseButton;

            if (target instanceof HTMLElement) {
                target.focus();
            }
        }
    };

    const addManagedFileFromAsset = (
        assetId: number,
        filename: string,
        uploadToken: string | null = null,
        deleteToken: string | null = null,
        uploadUid: string | null = null,
        attachToken: string | null = null,
    ) => {
        const { listItem, removeButton, sortUpButton, sortDownButton } = createListItem(field, filename);
        listItem.classList.add('is-complete');
        fileList.append(listItem);

        const managedFile: ManagedFile = {
            assetId,
            uploadToken,
            deleteToken,
            uploadUid,
            attachToken,
            filename,
            uppyFileId: null,
            listItem,
        };

        registerManagedFile(managedFile, removeButton, sortUpButton, sortDownButton);
        state.files.push(managedFile);
        syncSortControls();
    };

    const hydrateExistingAssets = async() => {
        const token = ++hydrationToken;
        const assetIds = readAssetIdsFromDom(field, assetInputName);

        if (!assetIds.length) {
            return;
        }

        const uploadTokens = readUploadTokensFromDom(field, assetInputName);

        try {
            const response = await requestJson<HydrateResponse>(hydrateEndpoint, {
                profile: resolvedForm?.dataset.formieRequestProfile as BrowserRequestOptions['profile'],
                method: 'POST',
                body: buildHydrateFormData(resolvedForm, field, assetIds, uploadTokens),
            });

            // A response from an earlier page mount must not repopulate a reset
            // form or overwrite the current upload manager's selection.
            if (token !== hydrationToken) {
                return;
            }

            const assets = response.assets || [];
            const assetsById = new Map(assets.map((asset) => {
                return [toPositiveInt(asset.assetId), asset] as const;
            }).filter(([assetId]) => {
                return assetId !== null;
            }));

            assetIds.forEach((assetId) => {
                if (state.files.some((file) => {
                    return file.assetId === assetId;
                })) {
                    return;
                }

                const asset = assetsById.get(assetId);

                if (!asset) {
                    return;
                }

                addManagedFileFromAsset(
                    assetId,
                    asset.filename || `Asset #${assetId}`,
                    toTrimmedString(asset.uploadToken) || uploadTokens[assetId] || null,
                    toTrimmedString(asset.deleteToken) || null,
                    toTrimmedString(asset.uploadUid) || null,
                    toTrimmedString(asset.attachToken) || null,
                );
            });

            syncUploadedAssetsEvent(state);
            syncSortControls();
        } catch (error) {
            debug.warn('Failed to hydrate uploaded assets.', { error });
        }
    };

    const getManagedFileByUppyId = (uppyFileId: string | undefined): ManagedFile | null => {
        if (!uppyFileId) {
            return null;
        }

        return state.files.find((file) => {
            return file.uppyFileId === uppyFileId;
        }) || null;
    };

    uppy.on('upload-progress', (uppyFile, progress) => {
        const managedFile = getManagedFileByUppyId(uppyFile?.id);

        if (!managedFile) {
            return;
        }

        const total = progress.bytesTotal || 0;
        const uploaded = progress.bytesUploaded || 0;
        const percent = total > 0 ? Math.round((uploaded / total) * 100) : 0;

        applyUploadTransferProgress(managedFile.listItem, percent, {
            loaded: uploaded,
            total,
        });
    });

    uppy.on('upload-retry', (retryFile) => {
        const managedFile = getManagedFileByUppyId(retryFile?.id);

        if (!managedFile) {
            return;
        }

        setIndeterminateUploadProgress(managedFile.listItem, translateMessage('Retrying…'), 'retrying');
    });

    uppy.on('upload-success', (successFile, response) => {
        const managedFile = getManagedFileByUppyId(successFile?.id);

        if (!managedFile) {
            return;
        }

        const errorEl = managedFile.listItem.querySelector('[data-formie-upload-manager-error]');
        const body = isRecord(response?.body) ? response.body as UploadResponse : {};
        const assetId = toPositiveInt(body.assetId);

        if (!body.success || !assetId) {
            markUploadFailed(managedFile.listItem);
            syncStatusInput(state);

            if (errorEl instanceof HTMLElement) {
                errorEl.hidden = false;
                errorEl.textContent = translateMessage('Upload failed.');
                const validationError = body.errors
                    ? Object.values(body.errors).flat().find(Boolean)
                    : null;

                if (validationError) {
                    errorEl.textContent = validationError;
                }
            }

            return;
        }

        managedFile.assetId = assetId;
        managedFile.uploadToken = toTrimmedString(body.uploadToken) || null;
        managedFile.deleteToken = toTrimmedString(body.deleteToken) || null;
        managedFile.uploadUid = toTrimmedString(body.uploadUid) || null;
        managedFile.attachToken = toTrimmedString(body.attachToken) || null;
        managedFile.filename = body.filename || managedFile.filename;
        markUploadComplete(managedFile.listItem);
        syncUploadedAssetsEvent(state);
        syncSortControls();
    });

    uppy.on('upload-error', (errorFile, error, response) => {
        const managedFile = getManagedFileByUppyId(errorFile?.id);

        if (!managedFile) {
            return;
        }

        const errorEl = managedFile.listItem.querySelector('[data-formie-upload-manager-error]');
        markUploadFailed(managedFile.listItem);
        syncStatusInput(state);

        if (errorEl instanceof HTMLElement) {
            errorEl.hidden = false;
            errorEl.textContent = parseUploadErrorMessage(response, error);
        }
    });

    uppy.on('file-added', (file) => {
        const capacity = remainingUploadCapacity();

        if (capacity !== null && capacity <= 0) {
            uppy.removeFile(file.id);
            uppy.info(translateMessage('File limit reached.'), 'error', 3000);
            return;
        }

        uppy.setFileMeta(file.id, getUploadContext(resolvedForm, field, dropzone));

        const { listItem, removeButton, sortUpButton, sortDownButton } = createListItem(field, file.name || 'Upload');
        fileList.append(listItem);

        const managedFile: ManagedFile = {
            assetId: null,
            uploadToken: null,
            uploadUid: null,
            attachToken: null,
            filename: file.name || 'Upload',
            uppyFileId: file.id,
            listItem,
        };

        registerManagedFile(managedFile, removeButton, sortUpButton, sortDownButton);
        state.files.push(managedFile);
        syncStatusInput(state);
        syncSortControls();
    });

    const addSelectedFiles = (files: File[]) => {
        clearSelectionError();
        filesOverLimit = [];
        const wasFull = maxFiles ? countListedFiles(uppy.getState().files) >= maxFiles : false;

        try {
            uppy.addFiles(files.map((file) => {
                return {
                    name: file.name,
                    type: file.type,
                    data: file,
                };
            }));
        } catch (error) {
            if (error instanceof Error) {
                uppy.info(error.message, 'error', 3000);
            }
        }

        if (wasFull) {
            uppy.info(translateMessage('File limit reached.'), 'error', 3000);
        } else if (filesOverLimit.length) {
            uppy.info(translateMessage('You can only upload {count, plural, one{# file} other{# files}}, so {files} {skipped, plural, one{wasn’t} other{weren’t}} added.', {
                count: maxFiles ?? 0,
                files: filesOverLimit.join(', '),
                skipped: filesOverLimit.length,
            }), 'error', 3000);
        }
    };

    const openBrowseDialog = () => {
        if (isFull()) {
            // Cleared first, so a screen reader announces the message again.
            clearSelectionError();
            uppy.info(translateMessage('File limit reached.'), 'error', 3000);

            return;
        }

        browseInput.click();
    };

    browseButton?.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        openBrowseDialog();
    }, { signal: listeners.signal });

    dropzone.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest(BROWSE_BUTTON_SELECTOR)) {
            return;
        }

        openBrowseDialog();
    }, { signal: listeners.signal });

    // The dropzone is only focusable when a custom template makes it so. Keys pressed on Browse go through its own click.
    dropzone.addEventListener('keydown', (event) => {
        if (event.target !== dropzone) {
            return;
        }

        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            openBrowseDialog();
        }
    }, { signal: listeners.signal });

    browseInput.addEventListener('change', () => {
        if (!browseInput.files?.length) {
            return;
        }

        const files = Array.from(browseInput.files);
        browseInput.value = '';
        addSelectedFiles(files);
    }, { signal: listeners.signal });

    ['dragenter', 'dragover'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            setDropzoneActive(true);
        }, { signal: listeners.signal });
    });

    ['dragleave', 'drop'].forEach((eventName) => {
        dropzone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            setDropzoneActive(false);
        }, { signal: listeners.signal });
    });

    dropzone.addEventListener('drop', (event) => {
        const transfer = event.dataTransfer;

        if (!transfer?.files?.length) {
            return;
        }

        addSelectedFiles(Array.from(transfer.files));
    }, { signal: listeners.signal });

    const resetHandler = () => {
        hydrationToken += 1;
        clearSelectionError();
        state.files.forEach((managedFile) => {
            managedFile.listItem.remove();
        });
        state.files = [];
        uppy.cancelAll();
        syncUploadedAssetsEvent(state);
        syncSortControls();
    };

    resolvedForm?.addEventListener(FORM_RESET_EVENT, resetHandler);

    void hydrateExistingAssets();

    return () => {
        hydrationToken += 1;
        listeners.abort();
        resolvedForm?.removeEventListener(FORM_RESET_EVENT, resetHandler);
        uppy.destroy();
        selectionError.remove();
        // Keep the submitted references for Back navigation, but let the next
        // mount render fresh rows and attach exactly one set of controls.
        state.files.forEach((managedFile) => { managedFile.listItem.remove(); });
        state.files = [];
    };
}

export const uploadManagerModule: BrowserModuleDefinition = {
    moduleId: `formie:${MODULE_ID}`,
    version: 2,
    surfaces: ['server-rendered', 'client-rendered', 'cp-edit'],
    kind: 'field',
    match: (ctx) => {
        return !!ctx.target.querySelector(ROOT_SELECTOR);
    },
    setup: async(ctx) => {
        const options = (ctx.options || {}) as UploadManagerOptions;
        const form = ctx.form;
        const boundFields = new WeakSet<HTMLElement>();
        const unbinds: Array<() => void> = [];

        registerValidators(form);

        const bindFieldsInRoot = (root: ParentNode) => {
            const fieldCandidates = new Set<HTMLElement>();

            if (root instanceof HTMLElement && root.hasAttribute('data-formie-field-handle')) {
                fieldCandidates.add(root);
            }

            if (root instanceof Element) {
                root.querySelectorAll('[data-formie-field-handle]').forEach((element) => {
                    if (element instanceof HTMLElement) {
                        fieldCandidates.add(element);
                    }
                });

                root.querySelectorAll(ROOT_SELECTOR).forEach((element) => {
                    const field = element.closest('[data-formie-field-handle]');

                    if (field instanceof HTMLElement) {
                        fieldCandidates.add(field);
                    }
                });
            }

            fieldCandidates.forEach((field) => {
                if (boundFields.has(field) || !field.querySelector(ROOT_SELECTOR)) {
                    return;
                }

                boundFields.add(field);
                unbinds.push(bindUploadManagerField(field, form, options));
            });
        };

        // Only bind the fields in this instance's own target. The module loader mounts a separate instance, with that field's
        // own settings, on each Repeater row's field as the row is added. Binding new rows from here as well gave every row
        // one extra binding for each Upload Manager already on the page, so a dropped file was added several times.
        bindFieldsInRoot(ctx.target);

        debug.log('Module setup.', { count: unbinds.length });

        await ctx.emit('formie:module:upload-manager:init', {
            count: unbinds.length,
        });

        return {
            // Server-rendered forms check these states with the validators above, which show the message on the field.
            beforeSubmit: ctx.surface === 'client-rendered'
                ? ({ form: submitForm, action, abort }) => {
                    const message = action === 'submit' ? uploadSubmitBlocker(submitForm) : null;

                    if (message) {
                        abort(message);
                    }
                }
                : undefined,
            destroy: () => {
                unbinds.forEach((unbind) => {
                    unbind();
                });
                unregisterValidators(form);
                debug.log('Module destroy.');
                void ctx.emit('formie:module:upload-manager:destroy', {});
            },
        };
    },
};
