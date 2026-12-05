export async function requestCatalog(url, { method = 'GET', body, signal, csrfToken } = {}) {
    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (method !== 'GET') headers['X-CSRF-TOKEN'] = csrfToken ?? document.querySelector('#catalog-csrf').value;
    if (body && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(body);
    }
    const requestedEndpoint = new URL(url, window.location.origin).pathname;
    let response;
    try {
        response = await fetch(url, { method, body, signal, headers, credentials: 'same-origin' });
    } catch (error) {
        if (error.name === 'AbortError') throw error;
        console.error('Catalogue network request failed', { endpoint: requestedEndpoint });
        throw Object.assign(error, { endpoint: requestedEndpoint });
    }
    const payload = response.status === 204 ? null : await response.json().catch(() => null);
    if (!response.ok || (response.status !== 204 && !payload)) {
        const endpoint = new URL(response.url || url, window.location.origin).pathname;
        console.error('Catalogue request failed', { status: response.status, endpoint });
        throw Object.assign(new Error(), { status: response.status, endpoint, errors: payload?.errors || {} });
    }
    return payload;
}

export function catalogUrl(base, params) {
    const url = new URL(base, window.location.origin);
    Object.entries(params).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) url.searchParams.set(key, value);
    });
    return url;
}

export function requestError(error, labels) {
    if (error.status === 401 || error.status === 419) return labels.session_expired;
    if (error.status === 403) return labels.forbidden;
    return Object.values(error.errors || {}).flat()[0] || labels.request_error;
}

export function uploadCatalog(url, body, csrfToken, progress) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        const endpoint = new URL(url, window.location.origin).pathname;
        request.open('POST', url);
        request.responseType = 'json';
        request.timeout = 120000;
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        request.setRequestHeader('X-CSRF-TOKEN', csrfToken);
        request.upload.onprogress = event => {
            if (event.lengthComputable) progress(Math.round(100 * event.loaded / event.total));
        };
        const fail = () => reject(Object.assign(new Error(), {
            status: request.status, endpoint, errors: request.response?.errors ?? {},
        }));
        request.onload = () => request.status >= 200 && request.status < 300 && request.response ? resolve(request.response) : fail();
        request.onerror = fail;
        request.ontimeout = fail;
        request.onabort = fail;
        request.send(body);
    });
}
