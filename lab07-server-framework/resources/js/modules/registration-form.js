import { ApiError, fetchAvailability } from './api.js';

export function initRegistrationForm(form) {
    initCharacterCounters(form);
    initHints(form);
    initAttendanceDetails(form);
    initAvailability(form);
}

function initCharacterCounters(form) {
    form.querySelectorAll('[data-char-counter]').forEach((input) => {
        const output = form.querySelector(`#${input.dataset.charCounter}`);
        const max = Number(input.getAttribute('maxlength'));
        const update = () => {
            output.textContent = `${max - input.value.length} characters remaining`;
        };
        input.addEventListener('input', update);
        update();
    });
}

function initHints(form) {
    form.querySelectorAll('[data-hint]').forEach((input) => {
        const hint = form.querySelector(`#${input.dataset.hint}`);
        input.addEventListener('blur', () => {
            if (input.value === '') {
                hint.textContent = '';
                return;
            }
            hint.textContent = input.validity.valid ? '' : input.validationMessage;
        });
    });
}

function initAttendanceDetails(form) {
    const panels = form.querySelectorAll('[data-attendance-detail]');
    const update = () => {
        const mode = form.querySelector('input[name="attendance_mode"]:checked')?.value;
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.attendanceDetail !== mode;
        });
    };
    form.querySelectorAll('input[name="attendance_mode"]').forEach((radio) => radio.addEventListener('change', update));
    update();
}

function initAvailability(form) {
    const select = form.elements.event_id;
    const output = form.querySelector('[data-availability]');
    if (!select || !output) return;

    let controller = null;

    const show = (state, text) => {
        output.dataset.state = state;
        output.className = `form-text ${state === 'error' ? 'text-danger' : state === 'empty' ? 'text-warning-emphasis' : ''}`;
        output.textContent = text;
    };

    const load = async () => {

        controller?.abort();

        if (!select.value) {
            show('idle', '');
            return;
        }

        controller = new AbortController();
        const { signal } = controller;
        show('loading', 'Checking availability…');

        try {
            const data = await fetchAvailability(select.value, { signal });
            if (signal.aborted) return;

            if (data.seats_left === 0) {
                show('empty', 'This event is full.');
            } else {
                show('success', `${data.seats_left} of ${data.capacity} seats left.`);
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            const message = error instanceof ApiError && error.status === 404
                ? 'This event is no longer available.'
                : 'Could not check availability. You can still submit the form.';
            show('error', message);
        }
    };

    select.addEventListener('change', load);
    if (select.value) load();
}
