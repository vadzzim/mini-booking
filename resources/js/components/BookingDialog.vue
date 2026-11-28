<script setup>
import { reactive, ref } from 'vue';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import { createBooking } from '../api';
import { dayLabel, dayKey, slotRange } from '../time';

const props = defineProps({
    timeSlot: { type: Object, default: null },
});
const visible = defineModel('visible', { type: Boolean, default: false });
// booked(bookingId): the server created the booking (id is null if the body was unreadable).
// conflict(message): the slot is taken or already past (409).
const emit = defineEmits(['booked', 'conflict']);

// Kept between openings: the same person often books several slots.
// Field names match the API, so 422 errors map onto them directly.
const form = reactive({ customer_name: '', customer_email: '' });
const fieldErrors = ref({});
const errorMessage = ref('');
const submitting = ref(false);

function clearErrors() {
    fieldErrors.value = {};
    errorMessage.value = '';
}

// Called only after the browser has checked the required fields.
async function submit() {
    if (submitting.value) {
        return;
    }

    submitting.value = true;
    clearErrors();

    try {
        const booking = await createBooking({ slot_id: props.timeSlot.id, ...form });
        visible.value = false;
        // 201 already means "created": a missing body must not look like a failure.
        emit('booked', booking?.id ?? null);
    } catch (error) {
        if (error.status === 422) {
            // The form stays filled; slot_id is not a form field, so its error goes on top.
            fieldErrors.value = error.data?.errors ?? {};
            errorMessage.value = fieldErrors.value.slot_id?.[0] ?? '';
        } else if (error.status === 409) {
            visible.value = false;
            emit('conflict', error.message);
        } else {
            // Network or server failure: the same button sends the form again.
            errorMessage.value = `Бронь не создана. ${error.message} Повторите попытку.`;
        }
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <!-- While the request runs the dialog cannot be closed and the form cannot be sent again. -->
    <Dialog
        v-model:visible="visible"
        modal
        :draggable="false"
        :closable="!submitting"
        :close-on-escape="!submitting"
        header="Бронирование"
        :style="{ width: '26rem', maxWidth: 'calc(100vw - 2rem)' }"
        @show="clearErrors"
    >
        <form v-if="timeSlot" class="booking-form" @submit.prevent="submit">
            <p class="booking-form__slot">
                <span>{{ dayLabel(dayKey(timeSlot.starts_at)) }}</span>
                <strong>{{ slotRange(timeSlot) }}</strong>
            </p>

            <Message v-if="errorMessage" severity="error">{{ errorMessage }}</Message>

            <div class="booking-form__field">
                <label for="customer-name">Имя</label>
                <InputText
                    id="customer-name"
                    v-model="form.customer_name"
                    name="customer_name"
                    autocomplete="name"
                    maxlength="255"
                    required
                    autofocus
                    fluid
                    :invalid="!!fieldErrors.customer_name"
                    aria-describedby="customer-name-error"
                />
                <Message v-if="fieldErrors.customer_name" id="customer-name-error" severity="error" size="small" variant="simple">
                    {{ fieldErrors.customer_name[0] }}
                </Message>
            </div>

            <div class="booking-form__field">
                <label for="customer-email">Email</label>
                <InputText
                    id="customer-email"
                    v-model="form.customer_email"
                    name="customer_email"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    maxlength="255"
                    required
                    fluid
                    :invalid="!!fieldErrors.customer_email"
                    aria-describedby="customer-email-error"
                />
                <Message v-if="fieldErrors.customer_email" id="customer-email-error" severity="error" size="small" variant="simple">
                    {{ fieldErrors.customer_email[0] }}
                </Message>
            </div>

            <div class="booking-form__actions">
                <Button type="button" label="Отмена" severity="secondary" text :disabled="submitting" @click="visible = false" />
                <Button type="submit" label="Забронировать" :loading="submitting" />
            </div>
        </form>
    </Dialog>
</template>

<style scoped>
.booking-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.booking-form__slot {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    margin: 0;
    padding: 0.75rem 1rem;
    border-radius: var(--p-border-radius-md);
    background: var(--p-surface-100);
}

.booking-form__slot strong {
    font-size: 1.25rem;
    font-variant-numeric: tabular-nums;
}

.booking-form__field {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}

.booking-form__field label {
    font-weight: 600;
}

.booking-form__actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.5rem;
    flex-wrap: wrap;
}
</style>
