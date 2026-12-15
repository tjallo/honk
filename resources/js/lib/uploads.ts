import { t } from '@/lib/i18n';
import { complete, destroy, parts, store } from '@/routes/attachments';

/** Part URLs live five minutes; ask for a new one a bit before that. */
const URL_LIFETIME_MS = 4 * 60 * 1000;
const ATTEMPTS = 3;

type Urls = Record<string, string>;

export type UploadTarget = { type: string; id: number };

/** A JSON request with the CSRF token; throws the server's message when it fails. */
export async function send(
    method: string,
    url: string,
    body?: unknown,
): Promise<unknown> {
    const token = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1];
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    if (!response.ok) {
        const error = (await response.json().catch(() => null)) as {
            message?: string;
        } | null;

        throw new Error(
            error?.message ?? t('Something went wrong. Try again.'),
        );
    }

    return response.status === 204 ? null : response.json();
}

/** PUTs one part and returns its ETag. XMLHttpRequest, because fetch reports no upload progress. */
function put(
    url: string,
    body: Blob,
    signal: AbortSignal,
    onProgress: (sent: number) => void,
): Promise<string> {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        const abort = () => request.abort();
        const fail = () => {
            signal.removeEventListener('abort', abort);
            reject(new Error(t('Upload failed. Try again.')));
        };

        request.open('PUT', url);
        request.upload.onprogress = (event) => onProgress(event.loaded);
        request.onerror = fail;
        request.onabort = fail;
        request.onload = () => {
            const etag = request.getResponseHeader('ETag');

            if (request.status !== 200 || etag === null) {
                return fail();
            }

            signal.removeEventListener('abort', abort);
            resolve(etag);
        };
        signal.addEventListener('abort', abort);
        request.send(body);
    });
}

/** Uploads a file straight to storage in parts. `onProgress` gets a fraction. */
export async function upload(
    file: File,
    target: UploadTarget,
    onProgress: (fraction: number) => void,
    signal: AbortSignal,
): Promise<void> {
    const started = (await send('POST', store.url(), {
        attachable_type: target.type,
        attachable_id: target.id,
        name: file.name,
        size: file.size,
        type: file.type,
    })) as { id: number; part_size: number; urls: Urls };

    try {
        let urls = started.urls;
        let signedAt = Date.now();
        const etags: { number: number; etag: string }[] = [];
        const count = Math.ceil(file.size / started.part_size);

        for (let number = 1; number <= count; number++) {
            const from = (number - 1) * started.part_size;
            const part = file.slice(from, from + started.part_size);

            for (let attempt = 1; ; attempt++) {
                signal.throwIfAborted();

                if (attempt > 1 || Date.now() - signedAt > URL_LIFETIME_MS) {
                    const numbers = Array.from(
                        { length: count - number + 1 },
                        (_, index) => number + index,
                    );
                    const fresh = (await send('POST', parts.url(started.id), {
                        numbers,
                    })) as { urls: Urls };
                    urls = fresh.urls;
                    signedAt = Date.now();
                }

                try {
                    const etag = await put(urls[number], part, signal, (sent) =>
                        onProgress((from + sent) / file.size),
                    );
                    etags.push({ number, etag });
                    break;
                } catch (error) {
                    if (attempt === ATTEMPTS || signal.aborted) {
                        throw error;
                    }

                    await new Promise((done) =>
                        setTimeout(done, attempt * 2000),
                    );
                }
            }
        }

        await send('POST', complete.url(started.id), {
            parts: etags,
            type: file.type,
        });
    } catch (error) {
        await send('DELETE', destroy.url(started.id)).catch(() => null);

        throw error;
    }
}

export async function remove(id: number): Promise<void> {
    await send('DELETE', destroy.url(id));
}
