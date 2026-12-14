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

/**
 * Prefixes a path such as `/my-bundle/items/export` with the Studio API base path, for a plain `fetch`.
 * Requests made through Studio's `api` client get the prefix from its base query and do not need this.
 */
export function studioApiUrl(path: string): string {
    return `${getPrefix()}${path}`;
}

/**
 * Downloads a response body as a `Blob`. A `Blob` cannot be kept in the Redux store, so file downloads are
 * the one request that should not go through Studio's `api` client.
 */
export async function getBlob(url: string, signal?: AbortSignal): Promise<Blob> {
    const response = await fetch(url, { credentials: "same-origin", signal });

    if (!response.ok) {
        const body = await response.json().catch(() => null);
        throw new ApiRequestError(body?.message ?? `Request failed (${response.status})`, response.status);
    }

    return await response.blob();
}
