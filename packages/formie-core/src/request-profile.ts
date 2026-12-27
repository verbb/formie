export type RequestProfile = 'same-origin-browser' | 'cross-origin-public' | 'trusted-administrative';
export type BrowserRequestOptions = {
    profile?: Exclude<RequestProfile, 'trusted-administrative'>;
    /** Opaque credential returned by a previous public bootstrap, when resuming. */
    publicSession?: string;
};
const publicSessions = new Map<string, string>();
export async function browserRequest(url: string, init: RequestInit, options: BrowserRequestOptions = {}): Promise<Response> {
    const profile = options.profile ?? 'same-origin-browser';
    const headers = browserRequestHeaders(url, options, init.headers);
    const response = await fetch(url, { ...init, headers, credentials: profile === 'cross-origin-public' ? 'omit' : 'same-origin' });
    const origin = new URL(url, typeof location === 'undefined' ? 'http://localhost' : location.href).origin;
    const token = response.headers.get('X-Formie-Session');
    if (profile === 'cross-origin-public' && token) publicSessions.set(origin, token);
    return response;
}

type SessionGate = { started: boolean; tail: Promise<void> };
const noop = () => { };

/**
 * Waits for this upload's turn to start the visitor's session, and returns a callback to call with whether the upload
 * succeeded once it has finished. Viewing a form starts no session, so a new visitor's first upload starts it, and Formie
 * stages the file in a folder named after it. Uploads sent at once would each start a session of their own, and the
 * browser keeps only one, so until a same-origin upload has succeeded they go one at a time. After that they run in
 * parallel again. Cross-origin uploads carry the session from their bootstrap. The state is shared through the global
 * object, so uploads from every Formie bundle on the page wait in the same queue.
 */
export async function waitForUploadSession(options: BrowserRequestOptions = {}): Promise<(succeeded: boolean) => void> {
    const key = Symbol.for('verbb.formie.uploadSession');
    const scope = globalThis as typeof globalThis & { [key: symbol]: SessionGate | undefined };
    const gate = scope[key] ??= { started: false, tail: Promise.resolve() };

    if ((options.profile ?? 'same-origin-browser') !== 'same-origin-browser' || gate.started) {
        return noop;
    }

    let release: () => void = noop;
    const previous = gate.tail;
    gate.tail = new Promise<void>((resolve) => { release = resolve; });
    await previous;

    // An earlier upload started the session while this one waited, so the rest no longer need to queue.
    if (gate.started) {
        release();

        return noop;
    }

    let finished = false;

    return (succeeded: boolean) => {
        if (finished) {
            return;
        }

        finished = true;
        gate.started ||= succeeded;
        release();
    };
}

export function browserRequestHeaders(url: string, options: BrowserRequestOptions = {}, initialHeaders?: HeadersInit): Headers {
    const profile = options.profile ?? 'same-origin-browser';
    if (!['same-origin-browser', 'cross-origin-public'].includes(profile)) {
        throw new Error('Client-rendered forms require a public browser profile. Use administrative API mutations for trusted administration.');
    }
    const headers = new Headers(initialHeaders);
    headers.set('X-Formie-Profile', profile);
    const origin = new URL(url, typeof location === 'undefined' ? 'http://localhost' : location.href).origin;
    if (profile === 'cross-origin-public') {
        const token = options.publicSession ?? publicSessions.get(origin);
        if (token) headers.set('X-Formie-Session', token);
    }
    return headers;
}
