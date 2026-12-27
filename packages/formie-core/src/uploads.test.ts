import { afterEach, beforeEach, expect, it, vi } from 'vitest';
import { stageTransportFiles } from './uploads';
import { browserRequest } from './request-profile';
import type { ClientFormDefinition, ClientFormSession } from './types';

afterEach(() => vi.unstubAllGlobals());

// Each test starts as a new visitor, before any upload has started their session.
beforeEach(() => {
    delete (globalThis as Record<symbol, unknown>)[Symbol.for('verbb.formie.uploadSession')];
});

const sessionDefinition = { handle: 'contact', pages: [{ rows: [{ fields: [{ id: 'files-id', handle: 'files', input: {} }] }] }], submission: { uploadEndpoint: '/upload' } } as unknown as ClientFormDefinition;
const sessionState = { tokens: { render: 'render-id' } } as unknown as ClientFormSession;
const staged = (uid: string) => new Response(JSON.stringify({ success: true, uploadUid: uid, attachToken: 'token-' + uid }));
const textFile = (name: string) => new File([name], name, { type: 'text/plain' });

// Resolves each fetch only when the test says so, to see which uploads are in flight together.
function deferredFetch() {
    const pending: Array<(response: Response) => void> = [];
    const fetch = vi.fn(() => new Promise<Response>((resolve) => pending.push(resolve)));
    vi.stubGlobal('fetch', fetch);

    return { fetch, pending, settle: () => new Promise((resolve) => setTimeout(resolve, 0)) };
}

it('stages nested files with scoped multipart context and carries public session credentials', async() => {
    const fetch = vi.fn()
        .mockResolvedValueOnce(new Response('{}', { headers: { 'X-Formie-Session': 'opaque-test-session' } }))
        .mockResolvedValueOnce(new Response(JSON.stringify({ success: true, uploadUid: 'pending-uid', attachToken: 'attachment-capability' })));
    vi.stubGlobal('fetch', fetch);
    await browserRequest('https://upload.test/bootstrap', {}, { profile: 'cross-origin-public' });
    const definition = { handle: 'contact', siteId: 2, pages: [{ rows: [{ fields: [{ id: 'items-id', handle: 'items', input: {}, client: { children: { mode: 'rows' } } }] }] }], submission: { uploadEndpoint: 'https://upload.test/upload' } } as unknown as ClientFormDefinition;
    const session = {
        tokens: {
            render: 'render-id',
            uploadCreate: 'upload-create-capability',
            csrf: { name: 'csrf', value: 'csrf-value' },
        },
        continuation: {
            submissionId: 42,
            draftContext: 'draft',
            draftContextToken: 'draft-token',
        },
    } as unknown as ClientFormSession;
    const file = new File(['hello'], 'hello.txt', { type: 'text/plain' });
    const result = await stageTransportFiles(definition, session, { 'items-id': [{ document: [file] }] }, { profile: 'cross-origin-public' });
    expect(result).toEqual({ 'items-id': [{ document: [{ uploadUid: 'pending-uid', attachToken: 'attachment-capability' }] }] });
    await stageTransportFiles(definition, session, { 'items-id': [{ document: [file] }] }, { profile: 'cross-origin-public' });
    expect(fetch).toHaveBeenCalledTimes(2);
    const init = fetch.mock.calls[1][1];
    expect(init.credentials).toBe('omit');
    expect(init.headers.get('X-Formie-Session')).toBe('opaque-test-session');
    expect(init.body).toBeInstanceOf(FormData);
    expect(init.body.get('fieldHandle')).toBe('items.0.document');
    expect(init.body.get('renderId')).toBe('render-id');
    expect(init.body.get('draftContextToken')).toBe('draft-token');
    expect(init.body.get('submissionId')).toBe('42');
    expect(init.body.get('uploadCreateToken')).toBe('upload-create-capability');
    expect(await init.body.get('file').text()).toBe('hello');
});

it('cannot elevate a public browser transport into trusted administration', async() => {
    const fetch = vi.fn(); vi.stubGlobal('fetch', fetch);
    await expect(browserRequest('https://example.test/submit', {}, { profile: 'trusted-administrative' as any })).rejects.toThrow(/administrative/);
    expect(fetch).not.toHaveBeenCalled();
});

it('stages files sent together one at a time until the first upload has started the session', async() => {
    const { fetch, pending, settle } = deferredFetch();
    const values = { 'files-id': [textFile('a.txt'), textFile('b.txt'), textFile('c.txt')] };
    const result = stageTransportFiles(sessionDefinition, sessionState, values, {});

    await settle();
    expect(fetch).toHaveBeenCalledTimes(1);
    pending[0](staged('a'));
    await settle();

    // With the session started, the rest go together.
    expect(fetch).toHaveBeenCalledTimes(3);
    pending[1](staged('b'));
    pending[2](staged('c'));
    expect(await result).toEqual({ 'files-id': ['a', 'b', 'c'].map((uid) => ({ uploadUid: uid, attachToken: 'token-' + uid })) });

    // Later uploads don't wait at all.
    const later = stageTransportFiles(sessionDefinition, sessionState, { 'files-id': [textFile('d.txt'), textFile('e.txt')] }, {});
    await settle();
    expect(fetch).toHaveBeenCalledTimes(5);
    pending[3](staged('d'));
    pending[4](staged('e'));
    await later;
});

it('stages cross-origin uploads without waiting, and passes the turn on when the first upload fails', async() => {
    const { fetch, pending, settle } = deferredFetch();

    // Cross-origin uploads carry their bootstrap's session, so they go together even before any upload succeeded.
    const crossOrigin = stageTransportFiles(sessionDefinition, sessionState, { 'files-id': [textFile('a.txt'), textFile('b.txt')] }, { profile: 'cross-origin-public' });
    await settle();
    expect(fetch).toHaveBeenCalledTimes(2);
    pending[0](staged('a'));
    pending[1](staged('b'));
    await crossOrigin;

    // They didn't start the same-origin session, and a failed upload doesn't either, so the next file goes after it.
    const result = stageTransportFiles(sessionDefinition, sessionState, { 'files-id': [textFile('c.txt'), textFile('d.txt')] }, {}).catch((error: Error) => error);
    await settle();
    expect(fetch).toHaveBeenCalledTimes(3);
    pending[2](new Response(JSON.stringify({ success: false }), { status: 400 }));
    await settle();
    expect(fetch).toHaveBeenCalledTimes(4);
    pending[3](staged('d'));
    expect(await result).toBeInstanceOf(Error);
});

it.each([
    ['an asset validation error', { success: false, errors: { tempFilePath: ['“cv.pdf” was refused by our malware check.'] } }, 200, '“cv.pdf” was refused by our malware check.'],
    ['a refused request', { message: '“cv.exe” is not allowed in this field.' }, 400, '“cv.exe” is not allowed in this field.'],
    ['no reason', { success: false }, 400, 'The file could not be staged. Please select it again.'],
    ['a blank reason', { success: false, message: '', errors: { tempFilePath: [] } }, 400, 'The file could not be staged. Please select it again.'],
    ['a page instead of JSON', '<!doctype html><title>Bad Gateway</title>', 502, 'The file could not be staged. Please select it again.'],
])('explains why a file was refused, given %s', async(_label, body, status, message) => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(typeof body === 'string' ? body : JSON.stringify(body), { status })));

    await expect(stageTransportFiles(sessionDefinition, sessionState, { 'files-id': [textFile('cv.pdf')] }, {})).rejects.toThrow(message);
});
