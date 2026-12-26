import 'bootstrap/dist/css/bootstrap.min.css';
import '../css/custom.css';
import 'bootstrap';

import { initEventFilter } from './modules/event-filter.js';
import { initRegistrationForm } from './modules/registration-form.js';

document.querySelectorAll('[data-event-filter]').forEach(initEventFilter);
document.querySelectorAll('[data-registration-form]').forEach(initRegistrationForm);
initErrorSummaryFocus();

function initErrorSummaryFocus() {
    const summary = document.querySelector('[data-error-summary]');
    if (summary) {
        summary.focus();
    }
}

const explorer = document.getElementById('event-explorer');
if (explorer) {
    import('./vue/main.js').then(({ mountEventExplorer }) => mountEventExplorer(explorer));
}
