/**
 * POST to the app and return the JSON answer. Failed responses throw an error
 * carrying the HTTP status and any validation errors.
 */
export async function post(url, body) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        },
        body,
        signal: AbortSignal.timeout(20000),
    });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw Object.assign(new Error(data.message || 'Request failed'), { status: response.status, errors: data.errors });
    }

    return data;
}
