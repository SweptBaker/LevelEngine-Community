(() => {
    'use strict';
    for (const form of document.querySelectorAll('[data-crew-schedule]')) {
        const choices = [...form.querySelectorAll('input[name="time_mode"]')];
        const dateField = form.querySelector('input[name="starts_at_local"]');
        const dateGroup = form.querySelector('[data-crew-date]');
        if (!choices.length || !dateField || !dateGroup) continue;
        const sync = () => {
            const scheduled = choices.some(choice => choice.value === 'scheduled' && choice.checked);
            dateGroup.hidden = !scheduled;
            dateField.required = scheduled;
            dateField.disabled = !scheduled;
        };
        choices.forEach(choice => choice.addEventListener('change', sync));
        window.addEventListener('pageshow', sync);
        sync();
    }
})();
