import {
    humanizeValidationMessage,
    mapValidationErrors,
} from './validation-errors';

export class JsonPostError extends Error {
    constructor(
        message: string,
        public fieldErrors: Record<string, string[]> = {},
        public status = 0,
    ) {
        super(message);
        this.name = 'JsonPostError';
    }

    get isConflict(): boolean {
        return this.status === 409;
    }
}

type ValidationPayload = {
    message?: string;
    errors?: Record<string, string[]>;
};

function xsrfToken(): string {
    return decodeURIComponent(
        document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.slice(11) ?? '',
    );
}

export async function jsonRequest<T>(
    method: 'POST' | 'PUT' | 'PATCH' | 'DELETE',
    url: string,
    body?: unknown,
    signal?: AbortSignal,
): Promise<T> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === undefined ? undefined : JSON.stringify(body),
        signal,
    });

    const text = await response.text();
    let data = {} as T & ValidationPayload;

    if (text !== '') {
        try {
            data = JSON.parse(text) as T & ValidationPayload;
        } catch {
            data = {
                message: 'Die Anfrage ist fehlgeschlagen.',
            } as T & ValidationPayload;
        }
    }

    if (!response.ok) {
        throw new JsonPostError(
            humanizeValidationMessage(
                data.message ?? 'Die Anfrage ist fehlgeschlagen.',
            ),
            mapValidationErrors(data.errors ?? {}),
            response.status,
        );
    }

    return data;
}

export async function jsonPost<T>(
    url: string,
    body: unknown,
    signal?: AbortSignal,
): Promise<T> {
    return jsonRequest<T>('POST', url, body, signal);
}

export async function jsonPut<T>(
    url: string,
    body: unknown,
    signal?: AbortSignal,
): Promise<T> {
    return jsonRequest<T>('PUT', url, body, signal);
}

export async function jsonDelete<T>(
    url: string,
    body?: unknown,
    signal?: AbortSignal,
): Promise<T> {
    return jsonRequest<T>('DELETE', url, body, signal);
}

export async function formDataPost<T>(
    url: string,
    body: FormData,
    signal?: AbortSignal,
): Promise<T> {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body,
        signal,
    });

    const text = await response.text();
    let data = {} as T & ValidationPayload;

    if (text !== '') {
        try {
            data = JSON.parse(text) as T & ValidationPayload;
        } catch {
            data = {
                message: 'Die Anfrage ist fehlgeschlagen.',
            } as T & ValidationPayload;
        }
    }

    if (!response.ok) {
        throw new JsonPostError(
            humanizeValidationMessage(
                data.message ?? 'Die Anfrage ist fehlgeschlagen.',
            ),
            mapValidationErrors(data.errors ?? {}),
            response.status,
        );
    }

    return data;
}
