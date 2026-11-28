// The API sends slot times in the schedule timezone with an explicit offset,
// e.g. "2026-11-28T09:00:00+03:00". Reading the date and time straight from
// that string shows the schedule time in any browser timezone.

// "2026-11-28T09:00:00+03:00" -> "2026-11-28"
export function dayKey(isoString) {
    return isoString.slice(0, 10);
}

// "2026-11-28T09:00:00+03:00" -> "09:00"
export function clockTime(isoString) {
    return isoString.slice(11, 16);
}

// "09:00–10:00"
export function slotRange(slot) {
    return `${clockTime(slot.starts_at)}–${clockTime(slot.ends_at)}`;
}

// "2026-11-28" -> "суббота, 28 ноября". The key is read as a UTC date
// and formatted in UTC, so the browser timezone cannot shift the day.
export function dayLabel(key) {
    return new Intl.DateTimeFormat('ru-RU', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        timeZone: 'UTC',
    }).format(new Date(`${key}T00:00:00Z`));
}

// The date picker works with local Date objects: convert by calendar fields.
export function dateToKey(date) {
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${date.getFullYear()}-${month}-${day}`;
}

export function keyToDate(key) {
    const [year, month, day] = key.split('-').map(Number);
    return new Date(year, month - 1, day);
}
