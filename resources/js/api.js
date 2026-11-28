// All requests to the backend JSON API live here.
// Failed requests throw an Error with a message for the user, the HTTP
// status (0 when the server was not reached) and the response body.

function apiError(message, status, data = null) {
    const error = new Error(message);
    error.status = status;
    error.data = data;
    return error;
}

async function request(url, options = {}) {
    let response;

    try {
        response = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
        });
    } catch {
        // fetch rejects only when there is no HTTP response at all.
        throw apiError('Нет связи с сервером.', 0);
    }

    // 204 has no body; a broken body should not hide the HTTP status.
    const data = response.status === 204 ? null : await response.json().catch(() => null);

    if (!response.ok) {
        // A 5xx body may hold debug details, so the user gets a plain message.
        const message = response.status < 500 && data?.message
            ? data.message
            : `Сервер ответил ошибкой ${response.status}.`;

        throw apiError(message, response.status, data);
    }

    return data;
}

export async function fetchSlots() {
    const { data } = await request('/api/slots');
    return data;
}

// Returns the new booking: { id }.
export function createBooking(booking) {
    return request('/api/bookings', {
        method: 'POST',
        body: JSON.stringify(booking),
    });
}

export function cancelBooking(id) {
    return request(`/api/bookings/${id}`, { method: 'DELETE' });
}
