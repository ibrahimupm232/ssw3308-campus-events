
export function initEventFilter(form) {
    const cards = [...document.querySelectorAll('[data-event-card]')];
    const status = document.querySelector('[data-filter-status]');
    const empty = document.querySelector('[data-filter-empty]');

    const apply = () => {
        const term = (form.elements.q?.value || '').trim().toLowerCase();
        const category = form.elements.category?.value || '';
        const onlyAvailable = form.elements.available?.checked ?? false;

        let visible = 0;
        cards.forEach((card) => {
            const matches =
                (!term || card.dataset.title.toLowerCase().includes(term)) &&
                (!category || card.dataset.category === category) &&
                (!onlyAvailable || Number(card.dataset.seats) > 0);

            card.hidden = !matches;
            if (matches) visible += 1;
        });

        if (status) {
            status.textContent = `${visible} ${visible === 1 ? 'event' : 'events'} shown`;
        }
        if (empty) {
            empty.hidden = visible !== 0;
        }
    };

    form.addEventListener('input', apply);
    form.addEventListener('change', apply);
    apply();
}
