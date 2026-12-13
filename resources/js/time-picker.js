let activePicker = null;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-time-picker]').forEach((root) => {
        const input = root.querySelector('[data-time-value]');
        const toggle = root.querySelector('[data-time-toggle]');
        const panel = root.querySelector('[data-time-panel]');
        const hours = Array.from(root.querySelectorAll('[data-time-hour]'));
        const minutes = Array.from(root.querySelectorAll('[data-time-minute]'));
        const preview = root.querySelector('[data-time-preview]');
        const done = root.querySelector('[data-time-done]');
        let selectedHour = '';
        let selectedMinute = '';

        function syncColumn(buttons, value, attribute) {
            buttons.forEach((button, index) => {
                const selected = button.dataset[attribute] === value;
                button.classList.toggle('is-selected', selected);
                button.setAttribute('aria-selected', String(selected));
                button.tabIndex = selected || (value === '' && index === 0) ? 0 : -1;
            });
        }

        function syncSelection() {
            syncColumn(hours, selectedHour, 'timeHour');
            syncColumn(minutes, selectedMinute, 'timeMinute');
            preview.textContent = (selectedHour === '' ? '--' : selectedHour) + ':' + (selectedMinute === '' ? '--' : selectedMinute);
        }

        function updateInput() {
            syncSelection();
            if (selectedHour !== '' && selectedMinute !== '') {
                input.value = selectedHour + ':' + selectedMinute;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function close() {
            panel.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
            activePicker = null;
        }

        function open() {
            if (activePicker) {
                activePicker.close();
            }
            if (/^([01][0-9]|2[0-3]):[0-5][0-9]$/.test(input.value)) {
                [selectedHour, selectedMinute] = input.value.split(':');
            } else {
                selectedHour = '';
                selectedMinute = '';
            }
            syncSelection();
            panel.classList.remove('hidden');
            toggle.setAttribute('aria-expanded', 'true');
            activePicker = { root, close };
            const focusedHour = hours.find(button => button.tabIndex === 0);
            focusedHour.focus();
            focusedHour.scrollIntoView({ block: 'nearest' });
            if (selectedMinute !== '') {
                minutes.find(button => button.dataset.timeMinute === selectedMinute).scrollIntoView({ block: 'nearest' });
            }
        }

        function bindColumn(buttons, selectValue) {
            buttons.forEach((button, index) => {
                button.addEventListener('click', () => {
                    selectValue(button.textContent.trim());
                    updateInput();
                });
                button.addEventListener('keydown', (event) => {
                    let next;
                    if (event.key === 'ArrowUp') {
                        next = Math.max(0, index - 1);
                    } else if (event.key === 'ArrowDown') {
                        next = Math.min(buttons.length - 1, index + 1);
                    } else if (event.key === 'Home') {
                        next = 0;
                    } else if (event.key === 'End') {
                        next = buttons.length - 1;
                    } else {
                        return;
                    }
                    event.preventDefault();
                    buttons[next].click();
                    buttons[next].focus();
                    buttons[next].scrollIntoView({ block: 'nearest' });
                });
            });
        }

        bindColumn(hours, value => { selectedHour = value; });
        bindColumn(minutes, value => { selectedMinute = value; });
        input.addEventListener('click', open);
        input.addEventListener('keydown', (event) => {
            if (['Enter', ' ', 'ArrowDown'].includes(event.key)) {
                event.preventDefault();
                open();
            }
        });
        toggle.addEventListener('click', () => {
            if (panel.classList.contains('hidden')) {
                open();
            } else {
                close();
            }
        });
        done.addEventListener('click', () => {
            close();
            input.focus();
        });
        root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !panel.classList.contains('hidden')) {
                event.preventDefault();
                event.stopPropagation();
                close();
                input.focus();
            }
        });
    });
});

document.addEventListener('click', (event) => {
    if (activePicker && !activePicker.root.contains(event.target)) {
        activePicker.close();
    }
});

document.addEventListener('focusin', (event) => {
    if (activePicker && !activePicker.root.contains(event.target)) {
        activePicker.close();
    }
});
