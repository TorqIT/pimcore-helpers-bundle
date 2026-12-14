import { getPrefix } from "@pimcore/studio-ui-bundle/api";

/** Thrown for a non-2xx response; the message is the response body's `message` when it has one. */
export class ApiRequestError extends Error {
    constructor(
        message: string,
        public readonly status: number,
    ) {
        super(message);
        this.name = "ApiRequestError";
    }
}

/** Prefixes a path such as `/my-bundle/items` with the Studio API base path. */
export function studioApiUrl(path: string): string {
    return `${getPrefix()}${path}`;
}

async function request(url: string, init: RequestInit): Promise<Response> {
    const response = await fetch(url, { credentials: "same-origin", ...init });

    if (!response.ok) {
        const body = await response.json().catch(() => null);
        throw new ApiRequestError(body?.message ?? `Request failed (${response.status})`, response.status);
    }

    return response;
}

export async function getJson<T>(url: string, signal?: AbortSignal): Promise<T> {
    const response = await request(url, { headers: { Accept: "application/json" }, signal });

    return (await response.json()) as T;
}

export async function sendJson<T>(url: string, body: unknown, signal?: AbortSignal): Promise<T> {
    const response = await request(url, {
        method: "POST",
        headers: { Accept: "application/json", "Content-Type": "application/json" },
        body: JSON.stringify(body),
        signal,
    });

    return (await response.json()) as T;
}

/** Uploads one file as multipart form data under the `file` field. */
export async function sendFile<T>(url: string, file: File, signal?: AbortSignal): Promise<T> {
    const body = new FormData();
    body.append("file", file);

    const response = await request(url, { method: "POST", headers: { Accept: "application/json" }, body, signal });

    return (await response.json()) as T;
}

export async function getBlob(url: string, signal?: AbortSignal): Promise<Blob> {
    const response = await request(url, { signal });

    return await response.blob();
}
