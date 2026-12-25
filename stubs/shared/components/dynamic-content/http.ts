import { t } from './i18n';
/** JSON request to the dashboard or the website endpoints; throws an Error with the first validation message. */
export async function request<T>(
    url: string,
    init: RequestInit = {},
): Promise<T> {
    const headers = new Headers(init.headers);
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');
    headers.set('X-XSRF-TOKEN', xsrfToken());

    const response = await fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers,
    });

    if (!response.ok) {
        const data = await response.json().catch(() => null);
        const firstError = data?.errors
            ? (Object.values(data.errors as Record<string, string[]>)[0]?.[0] ??
              null)
            : null;

        throw new Error(
            firstError ??
                data?.message ??
                t('common.requestFailed', { status: response.status }),
        );
    }

    // Deleting returns no content.
    return (response.status === 204 ? undefined : await response.json()) as T;
}

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}
