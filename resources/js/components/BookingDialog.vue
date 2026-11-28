<script setup>
import { reactive } from 'vue';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import { createBooking } from '../api';
import { dayLabel, dayKey, slotRange } from '../time';

const props = defineProps({
    timeSlot: { type: Object, default: null },
});
const visible = defineModel('visible', { type: Boolean, default: false });
const emit = defineEmits(['booked']);

// Kept between openings: the same person often books several slots.
const form = reactive({ name: '', email: '' });

// Called only after the browser has checked the required fields.
async function submit() {
    const booking = await createBooking({
        slot_id: props.timeSlot.id,
        customer_name: form.name,
        customer_email: form.email,
    });

    visible.value = false;
    emit('booked', booking.id);
}
</script>

<template>
    <Dialog
        v-model:visible="visible"
        modal
        :draggable="false"
        header="Бронирование"
        :style="{ width: '26rem', maxWidth: 'calc(100vw - 2rem)' }"
    >
        <form v-if="timeSlot" class="booking-form" @submit.prevent="submit">
            <p class="booking-form__slot">
                <span>{{ dayLabel(dayKey(timeSlot.starts_at)) }}</span>
                <strong>{{ slotRange(timeSlot) }}</strong>
            </p>

            <div class="booking-form__field">
                <label for="customer-name">Имя</label>
                <InputText
                    id="customer-name"
                    v-model="form.name"
                    name="customer_name"
                    autocomplete="name"
                    maxlength="255"
                    required
                    autofocus
                    fluid
                />
            </div>

            <div class="booking-form__field">
                <label for="customer-email">Email</label>
                <InputText
                    id="customer-email"
                    v-model="form.email"
                    name="customer_email"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    maxlength="255"
                    required
                    fluid
                />
            </div>

            <div class="booking-form__actions">
                <Button type="button" label="Отмена" severity="secondary" text @click="visible = false" />
                <Button type="submit" label="Забронировать" />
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
