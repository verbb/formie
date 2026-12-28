import { browserRequest } from '@verbb/formie-core';

import { definePaymentModule } from '#modules/payments/api';
import { appendFormCsrfToFormData } from '#utils/csrf';
import { createDebug } from '#utils/debug';
import { t } from '#utils/i18n';
import { getFormBrowserRequestOptions } from '#utils/request-profile';
import { loadScriptAndEnsureGlobal } from '#utils/scripts';

type GlobalPaymentsTokenSuccess = {
    paymentReference?: string;
};

type GlobalPaymentsTokenError = {
    reasons?: Array<{ code?: string; message?: string }>;
};

type GlobalPaymentsHostedField = {
    setText: (text: string) => void;
    setLabel: (label: string) => void;
};

type GlobalPaymentsCardForm = {
    on: (event: string, callback: (response: GlobalPaymentsTokenSuccess & GlobalPaymentsTokenError) => void) => void;
    ready: (callback: (fields: Record<string, GlobalPaymentsHostedField | undefined>) => void) => void;
    dispose?: () => void;
};

type GlobalPaymentsGlobal = {
    configure: (options: Record<string, unknown>) => void;
    creditCard: {
        form: (target: HTMLElement, options: Record<string, unknown>) => GlobalPaymentsCardForm;
    };
};

type GlobalPaymentsProviderOptions = {
    useSandbox?: boolean;
    accountName?: string | null;
    sessionToken?: string | null;
    sessionEndpoint?: string;
};

type GlobalPaymentsSession = {
    accessToken: string;
    expiresIn: number;
};

const SCRIPT_ID = 'FORMIE_GLOBAL_PAYMENTS_SCRIPT';
const SCRIPT_SRC = 'https://js.globalpay.com/4.1.21/globalpayments.js';
const API_VERSION = '2021-03-22';
const CARD_SELECTOR = '[data-formie-global-payments-card]';
const TOKEN_INPUT = 'globalPaymentsTokenId';

const debug = createDebug('payments', 'global-payments');

let extraForms = 0;

/**
 * The SDK finds its own elements again with a page-wide selector, so a second card form needs its own class prefix.
 * The first keeps the default, which some of the SDK's layout styles rely on.
 */
function getClassPrefix(): string {
    if (!document.querySelector('.secure-payment-form .credit-card-card-number-target')) {
        return 'credit-card-';
    }

    extraForms += 1;

    return `credit-card-${extraForms + 1}-`;
}

async function getSession(form: HTMLFormElement, handle: string, provider: GlobalPaymentsProviderOptions): Promise<GlobalPaymentsSession | null> {
    const formData = new FormData();
    appendFormCsrfToFormData(formData, form);
    formData.set('action', 'formie/payment-sessions/initialize');
    formData.append('handle', handle);
    formData.append('sessionToken', provider.sessionToken || '');

    try {
        const res = await browserRequest(provider.sessionEndpoint || form.action, {
            method: 'POST',
            body: formData,
        }, getFormBrowserRequestOptions(form));

        if (res.status < 200 || res.status >= 300) {
            debug.warn('Session request failed.', { status: res.status, statusText: res.statusText });

            return null;
        }

        const response = await res.json();

        if (!response.accessToken) {
            debug.warn('accessToken missing in session response.');

            return null;
        }

        return { accessToken: String(response.accessToken), expiresIn: Number(response.expiresIn) || 0 };
    } catch {
        debug.warn('Network error requesting a session.');

        return null;
    }
}

export const globalPaymentsModule = definePaymentModule<GlobalPaymentsProviderOptions, GlobalPaymentsGlobal | null, GlobalPaymentsCardForm | null>({
    moduleId: 'formie:global-payments',
    defaultRequiredInputSuffixes: [TOKEN_INPUT],
    load: async() => {
        await loadScriptAndEnsureGlobal<GlobalPaymentsGlobal>('GlobalPayments', {
            id: SCRIPT_ID,
            src: SCRIPT_SRC,
        });

        return (window as unknown as { GlobalPayments: GlobalPaymentsGlobal }).GlobalPayments;
    },
    mount: async(args) => {
        const { api, field, services, options, provider } = args;
        const placeholder = field.querySelector<HTMLElement>(CARD_SELECTOR);

        if (!placeholder || !api || !services.form) {
            return null;
        }

        const session = await getSession(services.form, options.handle, provider);

        if (!session) {
            services.addError(t('Unable to initialize payment session.'));

            return null;
        }

        const expiresAt = session.expiresIn ? Date.now() + (session.expiresIn * 1000) : Infinity;

        api.configure({
            accessToken: session.accessToken,
            apiVersion: API_VERSION,
            env: provider.useSandbox ? 'sandbox' : 'production',
            ...(provider.accountName ? { accountName: provider.accountName } : {}),
        });

        placeholder.innerHTML = '';
        const target = document.createElement('div');
        placeholder.appendChild(target);

        // Only the SDK's own button can send the card details, so visitors confirm the card before submitting the form.
        const cardForm = api.creditCard.form(target, {
            style: 'gp-default',
            prefix: getClassPrefix(),
        });

        // The SDK labels its button “Submit”, which would read the same as the form's own button.
        cardForm.ready((fields) => {
            fields.submit?.setText(t('Confirm Card'));
            fields.submit?.setLabel(t('Confirm Card'));
        });

        cardForm.on('token-success', (response) => {
            const token = String(response?.paymentReference || '').trim();

            services.removeError();
            services.removeSuccess();
            services.updateInputs(TOKEN_INPUT, token);

            if (token) {
                services.addSuccess(t('Card confirmed. Submit the form to complete payment.'));
            } else {
                services.addError(t('Unable to authorize payment. Please try again.'));
            }
        });

        cardForm.on('token-error', (response) => {
            services.removeSuccess();
            services.updateInputs(TOKEN_INPUT, '');

            services.addError(Date.now() >= expiresAt
                ? t('The card form has expired. Refresh the page and try again.')
                : (response?.reasons?.[0]?.message || t('Unable to authorize payment. Please try again.')));
        });

        return cardForm;
    },
    unmount: async({ field, widget, services }) => {
        widget?.dispose?.();
        services.updateInputs(TOKEN_INPUT, '');
        services.removeSuccess();

        const placeholder = field.querySelector<HTMLElement>(CARD_SELECTOR);

        if (placeholder) {
            placeholder.innerHTML = '';
        }
    },
    onBeforePayment: async({ services, widget }) => {
        if (services.hasToken()) {
            return true;
        }

        services.addError(widget
            ? t('Enter your card details and select “Confirm Card” before submitting.')
            : t('Unable to initialize payment session.'));

        return false;
    },
    onAfterSubmit: async({ services }) => {
        // Each token pays once, so a failed payment needs the card confirmed again.
        services.updateInputs(TOKEN_INPUT, '');
        services.removeSuccess();
    },
});
