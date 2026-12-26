import { createApp } from 'vue';
import EventExplorer from './EventExplorer.vue';
import { createEventsApi } from './services/events-api.js';

export function mountEventExplorer(el) {

    const config = {
        apiBase: el.dataset.apiBase,
        csrfToken: document.querySelector('meta[name="csrf-token"]').content,
        categories: JSON.parse(el.dataset.categories),
        user: JSON.parse(el.dataset.user || 'null'),
        loginUrl: el.dataset.loginUrl,
    };

    const app = createApp(EventExplorer, { categories: config.categories });
    app.provide('currentUser', config.user);
    app.provide('loginUrl', config.loginUrl);
    app.provide('eventsApi', createEventsApi({ baseUrl: config.apiBase, csrfToken: config.csrfToken }));
    app.mount(el);
}
