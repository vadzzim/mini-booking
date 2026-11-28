<script setup>
import { computed, onMounted, ref } from 'vue';
import Button from 'primevue/button';
import ConfirmDialog from 'primevue/confirmdialog';
import DatePicker from 'primevue/datepicker';
import Message from 'primevue/message';
import ProgressSpinner from 'primevue/progressspinner';
import Tag from 'primevue/tag';
import Toast from 'primevue/toast';
import { useConfirm } from 'primevue/useconfirm';
import { useToast } from 'primevue/usetoast';
import { cancelBooking, fetchSlots } from './api';
import { dateToKey, dayKey, dayLabel, keyToDate, slotRange } from './time';
import BookingDialog from './components/BookingDialog.vue';

const STATUSES = {
    free: { label: 'Свободен', severity: 'success' },
    booked: { label: 'Занят', severity: 'warn' },
    past: { label: 'Прошёл', severity: 'secondary' },
};

const confirm = useConfirm();
const toast = useToast();

const slots = ref([]);
const selectedDate = ref(null); // local Date from the date picker
const bookingSlot = ref(null);
const bookingDialogVisible = ref(false);
const loading = ref(false);
const cancellingId = ref(null); // booking whose cancel request is running
// Failed steps as { message, retryLabel, retry }, kept apart so one cannot hide
// the other. Retry repeats only the failed step: after the server has confirmed
// a booking or a cancel, only the list is reloaded.
const loadFailure = ref(null);
const cancelFailure = ref(null);
const failures = computed(() => [loadFailure.value, cancelFailure.value].filter(Boolean));

const selectedDay = computed(() => (selectedDate.value ? dateToKey(selectedDate.value) : null));
const daySlots = computed(() => slots.value.filter((slot) => dayKey(slot.starts_at) === selectedDay.value));
const freeCount = computed(() => daySlots.value.filter((slot) => slot.status === 'free').length);

// The picker only offers days that exist in the schedule.
const minDate = computed(() => (slots.value.length ? keyToDate(dayKey(slots.value[0].starts_at)) : null));
const maxDate = computed(() => (slots.value.length ? keyToDate(dayKey(slots.value.at(-1).starts_at)) : null));

let lastLoad = 0;

// failedMessage explains what the user should know if the refresh fails.
async function loadSlots(failedMessage = 'Не удалось загрузить расписание.') {
    const load = ++lastLoad;
    loading.value = true;
    loadFailure.value = null;

    try {
        const data = await fetchSlots();

        // A newer refresh has started meanwhile: its answer is fresher.
        if (load !== lastLoad) {
            return;
        }

        slots.value = data;
    } catch (error) {
        if (load === lastLoad) {
            loadFailure.value = {
                message: `${failedMessage} ${error.message}`,
                retryLabel: 'Обновить расписание',
                retry: () => loadSlots(failedMessage),
            };
        }
        return;
    } finally {
        if (load === lastLoad) {
            loading.value = false;
        }
    }

    // On first load show the nearest day that still has upcoming slots.
    if (!selectedDate.value && slots.value.length) {
        const upcoming = slots.value.find((slot) => slot.status !== 'past') ?? slots.value.at(-1);
        selectedDate.value = keyToDate(dayKey(upcoming.starts_at));
    }
}

function openBooking(slot) {
    bookingSlot.value = slot;
    bookingDialogVisible.value = true;
}

// bookingId is null if the 201 response body could not be read.
async function onBooked(bookingId) {
    // The server has confirmed the booking: show it at once, even if the refresh fails.
    const slot = slots.value.find((item) => item.id === bookingSlot.value.id);
    if (slot) {
        slot.status = 'booked';
        slot.booking_id = bookingId;
    }

    const number = bookingId ? `№${bookingId} ` : '';
    toast.add({ severity: 'success', summary: 'Слот забронирован', detail: `Бронь ${number}создана.`, life: 4000 });
    await loadSlots(`Бронь ${number}создана, но расписание не обновилось.`);
}

async function onConflict(message) {
    toast.add({ severity: 'warn', summary: 'Слот недоступен', detail: message, life: 6000 });
    await loadSlots();
}

function confirmCancel(slot) {
    confirm.require({
        header: 'Отменить бронь?',
        message: `${dayLabel(dayKey(slot.starts_at))}, ${slotRange(slot)}. Бронь будет удалена.`,
        defaultFocus: 'reject',
        rejectProps: { label: 'Не отменять', severity: 'secondary', outlined: true },
        acceptProps: { label: 'Отменить бронь', severity: 'danger' },
        accept: () => cancel(slot.booking_id),
    });
}

// One cancel at a time: the other cancel buttons are disabled meanwhile.
async function cancel(bookingId) {
    if (cancellingId.value) {
        return;
    }

    cancellingId.value = bookingId;
    cancelFailure.value = null;

    try {
        await cancelBooking(bookingId);
        toast.add({ severity: 'info', summary: 'Бронь отменена', life: 4000 });
    } catch (error) {
        if (error.status !== 404) {
            cancelFailure.value = {
                message: `Бронь не отменена. ${error.message}`,
                retryLabel: 'Повторить отмену',
                retry: () => cancel(bookingId),
            };
            return;
        }

        // Cancelled earlier, e.g. in another tab: the booking is gone all the same.
        toast.add({ severity: 'warn', summary: 'Бронь уже отменена', detail: 'Её отменили раньше, например в другой вкладке.', life: 6000 });
    } finally {
        cancellingId.value = null;
    }

    // The booking no longer exists: show it at once, even if the refresh fails.
    const slot = slots.value.find((item) => item.booking_id === bookingId);
    if (slot) {
        slot.booking_id = null;
        slot.status = slot.status === 'past' ? 'past' : 'free';
    }

    await loadSlots('Бронь отменена, но расписание не обновилось.');
}

onMounted(loadSlots);
</script>

<template>
    <Toast position="bottom-center" :breakpoints="{ '640px': { width: 'calc(100vw - 2rem)' } }" />
    <ConfirmDialog :draggable="false" :style="{ width: '26rem', maxWidth: 'calc(100vw - 2rem)' }" />
    <BookingDialog
        v-model:visible="bookingDialogVisible"
        :time-slot="bookingSlot"
        @booked="onBooked"
        @conflict="onConflict"
    />

    <main class="page">
        <header class="page__header">
            <h1>Переговорная</h1>
            <p>Бронирование по часам, ежедневно с 09:00 до 18:00. Время указано по расписанию переговорной.</p>
        </header>

        <div class="toolbar">
            <div class="toolbar__date">
                <label for="schedule-date">Дата</label>
                <DatePicker
                    v-model="selectedDate"
                    input-id="schedule-date"
                    :min-date="minDate"
                    :max-date="maxDate"
                    :manual-input="false"
                    show-icon
                    fluid
                />
            </div>
            <Button label="Обновить" severity="secondary" outlined :loading="loading" @click="loadSlots()" />
        </div>

        <Message v-for="failure in failures" :key="failure.retryLabel" class="failure" severity="error">
            <div class="failure__body">
                <span>{{ failure.message }}</span>
                <Button :label="failure.retryLabel" severity="danger" size="small" @click="failure.retry()" />
            </div>
        </Message>

        <div v-if="loading && !slots.length" class="initial-loading" role="status">
            <ProgressSpinner style="width: 2rem; height: 2rem" stroke-width="6" />
            <span>Загружаем расписание…</span>
        </div>

        <section v-if="selectedDay" aria-labelledby="day-heading">
            <div class="day__header">
                <h2 id="day-heading">{{ dayLabel(selectedDay) }}</h2>
                <p v-if="daySlots.length">Свободно {{ freeCount }} из {{ daySlots.length }}</p>
            </div>

            <Message v-if="!daySlots.length" severity="secondary">На этот день расписания нет. Выберите другую дату.</Message>

            <ul v-else class="slots">
                <li v-for="slot in daySlots" :key="slot.id" class="slot" :class="`slot--${slot.status}`">
                    <time class="slot__time" :datetime="slot.starts_at">{{ slotRange(slot) }}</time>
                    <Tag class="slot__status" :value="STATUSES[slot.status].label" :severity="STATUSES[slot.status].severity" />
                    <div class="slot__action">
                        <Button
                            v-if="slot.status === 'free'"
                            label="Забронировать"
                            :aria-label="`Забронировать ${slotRange(slot)}`"
                            @click="openBooking(slot)"
                        />
                        <!-- A past slot may still hold a booking: it can be cancelled, the slot stays past. -->
                        <Button
                            v-else-if="slot.booking_id"
                            label="Отменить бронь"
                            :aria-label="`Отменить бронь ${slotRange(slot)}`"
                            severity="danger"
                            outlined
                            :loading="cancellingId === slot.booking_id"
                            :disabled="cancellingId !== null"
                            @click="confirmCancel(slot)"
                        />
                    </div>
                </li>
            </ul>
        </section>
    </main>
</template>

<style>
body {
    margin: 0;
    font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
    color: var(--p-text-color);
    background: var(--p-surface-50);
}
</style>

<style scoped>
.page {
    max-width: 44rem;
    margin: 0 auto;
    padding: 1.5rem 1rem 3rem;
}

.page__header h1 {
    margin: 0 0 0.25rem;
    font-size: 1.75rem;
}

.page__header p {
    margin: 0;
    color: var(--p-text-muted-color);
}

.toolbar {
    display: flex;
    align-items: flex-end;
    gap: 0.75rem;
    margin: 1.5rem 0;
}

.toolbar__date {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 0.375rem;
    max-width: 16rem;
}

.toolbar__date label {
    font-weight: 600;
}

.failure {
    margin-bottom: 1rem;
}

.failure__body {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem 1rem;
}

.initial-loading {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--p-text-muted-color);
}

.day__header {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.25rem 1rem;
    margin-bottom: 0.75rem;
}

.day__header h2 {
    margin: 0;
    font-size: 1.25rem;
}

.day__header h2::first-letter {
    text-transform: uppercase;
}

.day__header p {
    margin: 0;
    color: var(--p-text-muted-color);
}

.slots {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin: 0;
    padding: 0;
    list-style: none;
}

.slot {
    display: grid;
    grid-template-columns: 7.5rem 1fr auto;
    align-items: center;
    gap: 0.75rem;
    min-height: 3.5rem;
    padding: 0.625rem 1rem;
    border: 1px solid var(--p-content-border-color);
    border-left: 4px solid var(--p-green-500);
    border-radius: var(--p-border-radius-lg);
    background: var(--p-content-background);
}

.slot--booked {
    border-left-color: var(--p-orange-500);
}

.slot--past {
    border-left-color: var(--p-surface-300);
    background: var(--p-surface-100);
}

.slot__time {
    font-size: 1.125rem;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
}

.slot--past .slot__time {
    color: var(--p-text-muted-color);
}

.slot__status {
    justify-self: start;
}

/* Phones: the action moves to its own full-width row, easy to tap. */
@media (max-width: 30rem) {
    .slot {
        grid-template-columns: auto 1fr;
    }

    .slot__status {
        justify-self: end;
    }

    .slot__action {
        grid-column: 1 / -1;
    }

    .slot__action:empty {
        display: none;
    }

    .slot__action :deep(.p-button) {
        width: 100%;
        min-height: 2.75rem;
    }

    .toolbar__date {
        max-width: none;
    }
}
</style>
