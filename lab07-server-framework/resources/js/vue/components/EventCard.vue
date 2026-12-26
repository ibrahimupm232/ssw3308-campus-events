<script setup>
import { computed } from 'vue';

const props = defineProps({
    event: {
        type: Object,
        required: true,
        validator: (e) => Number.isInteger(e.id) && typeof e.title === 'string' && Number.isInteger(e.seats_left),
    },
    selected: { type: Boolean, default: false },
});
const emit = defineEmits({
    select: (id) => Number.isInteger(id),
    register: (id) => Number.isInteger(id),
});

const startsAt = computed(() =>
    new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(props.event.starts_at)),
);
const isFull = computed(() => props.event.seats_left === 0);
</script>

<template>
    <article class="card h-100" :class="{ 'border-primary border-2': selected }">
        <div class="card-body">
            <span class="badge text-bg-light border text-capitalize">{{ event.category }}</span>
            <span v-if="isFull" class="badge text-bg-secondary ms-1">Full</span>
            <span v-else class="badge text-bg-success ms-1">{{ event.seats_left }} seats left</span>
            <h2 class="h5 card-title mt-2">{{ event.title }}</h2>
            <p class="card-text small">{{ event.description }}</p>
            <p class="card-text small text-body-secondary mb-2">{{ startsAt }} · {{ event.venue }}</p>
            <button type="button" class="btn btn-sm btn-outline-primary me-1" :aria-pressed="selected" @click="emit('select', event.id)">
                {{ selected ? 'Selected' : 'Select' }}
            </button>
            <button type="button" class="btn btn-sm btn-primary" :disabled="isFull" @click="emit('register', event.id)">Register</button>
        </div>
    </article>
</template>
