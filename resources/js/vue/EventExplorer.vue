<script setup>
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import EventCard from './components/EventCard.vue';
import FilterPanel from './components/FilterPanel.vue';
import RegistrationPanel from './components/RegistrationPanel.vue';

defineProps({
    categories: { type: Array, required: true },
});

const api = inject('eventsApi');

const filters = ref(readFiltersFromUrl());
const events = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const status = ref('loading');
const errorMessage = ref('');
const selectedId = ref(null);

const selectedEvent = computed(() => events.value.find((e) => e.id === selectedId.value) || null);
const isEmpty = computed(() => status.value === 'ready' && events.value.length === 0);
const resultText = computed(() =>
    status.value === 'ready' ? `${meta.value.total} ${meta.value.total === 1 ? 'event' : 'events'} found` : '',
);

function readFiltersFromUrl() {
    const params = new URLSearchParams(window.location.search);
    return {
        q: params.get('q') || '',
        category: params.get('category') || '',
        available: params.get('available') === '1',
        page: Math.max(1, Number.parseInt(params.get('page') || '1', 10) || 1),
    };
}

function writeFiltersToUrl(value, replace = false) {
    const params = new URLSearchParams();
    if (value.q) params.set('q', value.q);
    if (value.category) params.set('category', value.category);
    if (value.available) params.set('available', '1');
    if (value.page > 1) params.set('page', String(value.page));
    const query = params.toString();
    const url = `${window.location.pathname}${query ? `?${query}` : ''}`;
    if (url !== `${window.location.pathname}${window.location.search}`) {
        window.history[replace ? 'replaceState' : 'pushState'](null, '', url);
    }
}

function onPopState() {
    filters.value = readFiltersFromUrl();
}

let controller = null;
let debounceTimer = null;

async function load() {
    controller?.abort();
    controller = new AbortController();
    const { signal } = controller;

    status.value = 'loading';
    errorMessage.value = '';
    try {
        const body = await api.listEvents(filters.value, { signal });
        if (signal.aborted) return;
        events.value = body.data;
        meta.value = body.meta;
        status.value = 'ready';
        if (!events.value.some((e) => e.id === selectedId.value)) {
            selectedId.value = null;
        }
    } catch (error) {
        if (error.name === 'AbortError') return;
        errorMessage.value = error.message || 'Could not load events.';
        status.value = 'error';
    }
}

watch(
    filters,
    (value, oldValue) => {
        const typing = oldValue && value.q !== oldValue.q && Boolean(value.q) && Boolean(oldValue.q);

        writeFiltersToUrl(value, typing);
        clearTimeout(debounceTimer);
        const delay = oldValue && value.q !== oldValue.q ? 300 : 0;
        debounceTimer = setTimeout(load, delay);
    },
    { deep: true },
);

function updateFilters(next) {

    filters.value = { ...next, page: next.page ?? 1 };
}

function goToPage(page) {
    filters.value = { ...filters.value, page };
}

function onSelect(id) {
    selectedId.value = id;
}

function onRegistered({ eventId, seatsLeft }) {
    events.value = events.value.map((e) => (e.id === eventId ? { ...e, seats_left: seatsLeft } : e));
}

onMounted(() => {
    window.addEventListener('popstate', onPopState);
    load();
});

onBeforeUnmount(() => {
    window.removeEventListener('popstate', onPopState);
    controller?.abort();
});
</script>

<template>
    <div class="row g-4">
        <div class="col-12">
            <FilterPanel :model-value="filters" :categories="categories" @update:model-value="updateFilters" />
            <p class="text-body-secondary mt-2 mb-0" role="status" aria-live="polite">{{ resultText }}</p>
        </div>

        <div class="col-12 col-lg-8">
            <div v-if="status === 'loading'" class="d-flex align-items-center gap-2" role="status">
                <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                <span>Loading events…</span>
            </div>

            <div v-else-if="status === 'error'" class="alert alert-danger" role="alert">
                <p class="mb-2">{{ errorMessage }}</p>
                <button type="button" class="btn btn-sm btn-outline-danger" @click="load">Try again</button>
            </div>

            <p v-else-if="isEmpty">No events match your filters.</p>

            <template v-else>
                <div class="row row-cols-1 row-cols-md-2 g-3">
                    <div v-for="event in events" :key="event.id" class="col">
                        <EventCard
                            :event="event"
                            :selected="event.id === selectedId"
                            @select="onSelect"
                            @register="onSelect"
                        />
                    </div>
                </div>

                <nav v-if="meta.last_page > 1" class="mt-3" aria-label="Event pages">
                    <ul class="pagination">
                        <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
                            <button type="button" class="page-link" :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)">Previous</button>
                        </li>
                        <li class="page-item disabled"><span class="page-link">Page {{ meta.current_page }} of {{ meta.last_page }}</span></li>
                        <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
                            <button type="button" class="page-link" :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)">Next</button>
                        </li>
                    </ul>
                </nav>
            </template>
        </div>

        <div class="col-12 col-lg-4">
            <RegistrationPanel v-if="selectedEvent" :key="selectedEvent.id" :event="selectedEvent" @registered="onRegistered" />
            <p v-else class="text-body-secondary">Select an event to register.</p>
        </div>
    </div>
</template>
