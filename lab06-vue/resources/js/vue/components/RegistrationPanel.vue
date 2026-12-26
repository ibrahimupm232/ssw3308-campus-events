<script setup>
import { computed, inject, nextTick, reactive, ref } from 'vue';

const props = defineProps({
    event: { type: Object, required: true },
});
const emit = defineEmits(['registered']);
const api = inject('eventsApi');

const form = reactive({ name: '', email: '', attendance_mode: '', terms: false });
const errors = ref({});
const summary = ref('');
const success = ref('');
const submitting = ref(false);
const summaryEl = ref(null);

const isFull = computed(() => props.event.seats_left === 0);
const nameRemaining = computed(() => 100 - form.name.length);
const emailHint = computed(() =>
    form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email) ? 'This does not look like an email address yet.' : '',
);

const FIELD_LABELS = { name: 'Full name', email: 'Email', attendance_mode: 'Attendance mode', terms: 'Terms', event_id: 'Event' };

async function submit() {
    errors.value = {};
    summary.value = '';
    success.value = '';
    submitting.value = true;

    try {
        const body = await api.register({ ...form, terms: form.terms ? '1' : '', event_id: props.event.id });
        success.value = `You are registered for ${props.event.title}.`;
        emit('registered', { eventId: props.event.id, seatsLeft: body.seats_left });
        Object.assign(form, { name: '', email: '', attendance_mode: '', terms: false });
    } catch (error) {
        if (error.status === 422) {
            errors.value = error.errors;
            summary.value = Object.keys(error.errors).map((k) => FIELD_LABELS[k] || k).join(', ');
        } else if (error.status === 419) {
            summary.value = 'Your session expired. Reload the page and try again.';
        } else {
            summary.value = error.message || 'Registration failed. Please try again.';
        }
        await nextTick();
        summaryEl.value?.focus();
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <section class="card" aria-labelledby="reg-title">
        <div class="card-body">
            <h2 id="reg-title" class="h5">Register for {{ event.title }}</h2>
            <p class="small text-body-secondary">{{ event.seats_left }} of {{ event.capacity }} seats left</p>

            <div v-if="success" class="alert alert-success" role="status">{{ success }}</div>

            <div v-if="summary" ref="summaryEl" class="alert alert-danger" role="alert" tabindex="-1">
                <template v-if="Object.keys(errors).length">Please check: {{ summary }}</template>
                <template v-else>{{ summary }}</template>
            </div>

            <form novalidate @submit.prevent="submit">
                <div class="mb-3">
                    <label for="reg-name" class="form-label">Full name</label>
                    <input id="reg-name" v-model="form.name" class="form-control" :class="{ 'is-invalid': errors.name }"
                           maxlength="100" required autocomplete="name" aria-describedby="reg-name-help reg-name-err">
                    <div id="reg-name-help" class="form-text">{{ nameRemaining }} characters remaining</div>
                    <div v-if="errors.name" id="reg-name-err" class="invalid-feedback">{{ errors.name[0] }}</div>
                </div>
                <div class="mb-3">
                    <label for="reg-email" class="form-label">Email</label>
                    <input id="reg-email" v-model.trim="form.email" type="email" class="form-control" :class="{ 'is-invalid': errors.email }"
                           maxlength="255" required autocomplete="email" aria-describedby="reg-email-help reg-email-err">
                    <div id="reg-email-help" class="form-text">{{ emailHint }}</div>
                    <div v-if="errors.email" id="reg-email-err" class="invalid-feedback">{{ errors.email[0] }}</div>
                </div>
                <fieldset class="mb-3">
                    <legend class="form-label fs-6">Attendance mode</legend>
                    <div class="form-check form-check-inline">
                        <input id="reg-mode-in" v-model="form.attendance_mode" class="form-check-input" :class="{ 'is-invalid': errors.attendance_mode }" type="radio" value="in_person">
                        <label class="form-check-label" for="reg-mode-in">In person</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input id="reg-mode-online" v-model="form.attendance_mode" class="form-check-input" :class="{ 'is-invalid': errors.attendance_mode }" type="radio" value="online">
                        <label class="form-check-label" for="reg-mode-online">Online</label>
                    </div>
                    <div v-if="errors.attendance_mode" class="text-danger small">{{ errors.attendance_mode[0] }}</div>
                </fieldset>
                <div class="mb-3 form-check">
                    <input id="reg-terms" v-model="form.terms" class="form-check-input" :class="{ 'is-invalid': errors.terms }" type="checkbox">
                    <label class="form-check-label" for="reg-terms">I accept the event terms</label>
                    <div v-if="errors.terms" class="invalid-feedback">{{ errors.terms[0] }}</div>
                </div>
                <div v-if="errors.event_id" class="text-danger small mb-2">{{ errors.event_id[0] }}</div>
                <button type="submit" class="btn btn-primary" :disabled="submitting || isFull">
                    {{ submitting ? 'Registering…' : isFull ? 'Event full' : 'Register' }}
                </button>
            </form>
        </div>
    </section>
</template>
