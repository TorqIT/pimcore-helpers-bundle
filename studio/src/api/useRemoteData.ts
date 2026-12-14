import { useEffect, useState } from "react";
import { getJson } from "./request";

export interface RemoteData<T> {
    data: T | undefined;
    isLoading: boolean;
    error: string | undefined;
}

/**
 * Fetches JSON from `url` and refetches when it changes. Pass `undefined` to skip the request,
 * for example while a value the URL depends on is not chosen yet.
 */
export function useRemoteData<T>(url: string | undefined): RemoteData<T> {
    const [state, setState] = useState<RemoteData<T>>({ data: undefined, isLoading: url !== undefined, error: undefined });

    useEffect(() => {
        if (url === undefined) {
            setState({ data: undefined, isLoading: false, error: undefined });
            return;
        }

        const controller = new AbortController();
        setState((previous) => ({ ...previous, isLoading: true, error: undefined }));

        getJson<T>(url, controller.signal)
            .then((data) => {
                setState({ data, isLoading: false, error: undefined });
            })
            .catch((error: Error) => {
                if (!controller.signal.aborted) {
                    setState({ data: undefined, isLoading: false, error: error.message });
                }
            });

        return () => {
            controller.abort();
        };
    }, [url]);

    return state;
}
