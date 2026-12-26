
export class ApiError extends Error {
    constructor(message, status, errors = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

export function createEventsApi({ baseUrl, csrfToken }) {
    async function request(url, options = {}) {
        const response = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(options.body ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken } : {}),
                ...options.headers,
            },
            credentials: 'same-origin',
        });

        let body = null;
        try {
            body = await response.json();
        } catch {
            throw new ApiError('The server sent an invalid response.', response.status);
        }

        if (!response.ok) {
            throw new ApiError(body?.message || `Request failed (${response.status}).`, response.status, body?.errors || {});
        }
        return body;
    }

    return {
        listEvents(filters, { signal } = {}) {
            const params = new URLSearchParams();
            if (filters.q) params.set('q', filters.q);
            if (filters.category) params.set('category', filters.category);
            if (filters.available) params.set('available', '1');
            if (filters.page > 1) params.set('page', String(filters.page));
            return request(`${baseUrl}/events?${params}`, { signal });
        },

        register(payload) {
            return request('/registrations', { method: 'POST', body: JSON.stringify(payload) });
        },
    };
}
