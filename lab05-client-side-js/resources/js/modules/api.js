
export class ApiError extends Error {
    constructor(message, status) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

export async function getJson(url, { signal } = {}) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal,
    });

    let body;
    try {
        body = await response.json();
    } catch {
        throw new ApiError('The server sent an invalid response.', response.status);
    }

    if (!response.ok) {
        throw new ApiError(body?.message || `Request failed (${response.status}).`, response.status);
    }

    return body;
}

export function fetchAvailability(eventId, options) {
    return getJson(`/events/${encodeURIComponent(eventId)}/availability`, options);
}
