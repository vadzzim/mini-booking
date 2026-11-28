// All requests to the backend JSON API live here.

async function request(url, options = {}) {
    const response = await fetch(url, {
        ...options,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
    });

    // 204 has no body; a broken body should not hide the HTTP status.
    const data = response.status === 204 ? null : await response.json().catch(() => null);

    if (!response.ok) {
        const error = new Error(data?.message || `HTTP ${response.status}`);
        error.status = response.status;
        error.data = data;
        throw error;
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
