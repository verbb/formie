export type RequestProfile = 'same-origin-browser' | 'cross-origin-public' | 'trusted-administrative';
export type BrowserRequestOptions = {
    profile?: Exclude<RequestProfile, 'trusted-administrative'>;
    /** Opaque credential returned by a previous public bootstrap, when resuming. */
    publicSession?: string;
};
export declare function browserRequest(url: string, init: RequestInit, options?: BrowserRequestOptions): Promise<Response>;
/**
 * Waits for this upload's turn to start the visitor's session, and returns a callback to call with whether the upload
 * succeeded once it has finished. Viewing a form starts no session, so a new visitor's first upload starts it, and Formie
 * stages the file in a folder named after it. Uploads sent at once would each start a session of their own, and the
 * browser keeps only one, so until a same-origin upload has succeeded they go one at a time. After that they run in
 * parallel again. Cross-origin uploads carry the session from their bootstrap. The state is shared through the global
 * object, so uploads from every Formie bundle on the page wait in the same queue.
 */
export declare function waitForUploadSession(options?: BrowserRequestOptions): Promise<(succeeded: boolean) => void>;
export declare function browserRequestHeaders(url: string, options?: BrowserRequestOptions, initialHeaders?: HeadersInit): Headers;
//# sourceMappingURL=request-profile.d.ts.map