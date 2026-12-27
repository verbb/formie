import { afterEach, describe, expect, it, vi } from 'vitest';
import { createGraphqlClientTransport } from './graphql';
import type { ClientFormDefinition, ClientFormSession } from './types';

afterEach(() => vi.unstubAllGlobals());

async function submitWithPayment(payment: unknown) {
    const data = { submitFormieClientForm: { success: false, outcome: 'paymentActionRequired', payment } };
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({ data }), { status: 200 })));

    return createGraphqlClientTransport({ endpoint: '/api', formHandle: 'contact' }).submit({
        definition: { pages: [] } as unknown as ClientFormDefinition,
        session: { version: 1, tokens: {} } as ClientFormSession,
        values: {}, action: 'submit',
    });
}

describe('payment on a GraphQL submit result', () => {
    const payment = { status: 'requiresAction', action: { type: 'confirm' } };

    it('decodes the JSON string GraphQL returns', async () => {
        expect((await submitWithPayment(JSON.stringify(payment))).payment).toEqual(payment);
    });

    it('keeps an object or an empty payment as it is', async () => {
        expect((await submitWithPayment(payment)).payment).toEqual(payment);
        expect((await submitWithPayment(null)).payment).toBeNull();
    });
});
