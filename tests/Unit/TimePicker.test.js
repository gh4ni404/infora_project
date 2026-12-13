import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../resources/js/time-picker.js', import.meta.url), 'utf8');

function element(value = '') {
    const listeners = new Map();
    const classes = new Set();
    const attributes = new Map();
    const events = [];
    return {
        value, textContent: value, dataset: {}, tabIndex: -1, disabled: false, focused: false, events, attributes,
        classList: { add: name => classes.add(name), remove: name => classes.delete(name), contains: name => classes.has(name), toggle(name, enabled) { enabled ? classes.add(name) : classes.delete(name); } },
        addEventListener(type, callback) { listeners.set(type, callback); },
        setAttribute(name, next) { attributes.set(name, next); },
        dispatchEvent(event) { events.push(event); listeners.get(event.type)?.(event); },
        fire(type, event = {}) { listeners.get(type)?.(event); },
        click() { if (!this.disabled) this.fire('click'); },
        focus() { this.focused = true; },
        scrollIntoView() {},
    };
}

function render(values = ['']) {
    const documentListeners = new Map();
    const pickers = values.map(value => {
        const input = element(value);
        const toggle = element();
        const panel = element();
        panel.classList.add('hidden');
        const hours = Array.from({ length: 24 }, (_, index) => {
            const button = element(String(index).padStart(2, '0'));
            button.dataset.timeHour = button.textContent;
            return button;
        });
        const minutes = Array.from({ length: 60 }, (_, index) => {
            const button = element(String(index).padStart(2, '0'));
            button.dataset.timeMinute = button.textContent;
            return button;
        });
        const preview = element('--:--');
        const done = element();
        const parts = { input, toggle, panel, preview, done };
        const selectors = new Map(Object.entries({ value: input, toggle, panel, preview, done }).map(([name, part]) => ['[data-time-' + name + ']', part]));
        const root = element();
        root.querySelector = selector => selectors.get(selector);
        root.querySelectorAll = selector => selector === '[data-time-hour]' ? hours : minutes;
        root.contains = target => target === root || [...Object.values(parts), ...hours, ...minutes].includes(target);
        return { root, ...parts, hours, minutes };
    });
    const document = {
        querySelectorAll: () => pickers.map(picker => picker.root),
        addEventListener(type, callback) { documentListeners.set(type, callback); },
    };
    class Event {
        constructor(type, options) { this.type = type; Object.assign(this, options); }
    }
    runInNewContext(script, { document, Event });
    documentListeners.get('DOMContentLoaded')();
    return { pickers, fire: (type, target) => documentListeners.get(type)({ target }) };
}

test('an empty time picker waits for both hour and minute without choosing a default time', () => {
    const { pickers: [picker] } = render();
    picker.toggle.click();
    assert.equal(picker.panel.classList.contains('hidden'), false);
    assert.equal(picker.toggle.attributes.get('aria-expanded'), 'true');
    assert.equal(picker.hours[0].focused, true);
    assert.equal(picker.preview.textContent, '--:--');
    picker.hours[13].click();
    assert.equal(picker.preview.textContent, '13:--');
    assert.equal(picker.input.value, '');
    picker.minutes[5].click();
    assert.equal(picker.input.value, '13:05');
    assert.equal(picker.preview.textContent, '13:05');
    assert.equal(picker.hours[13].classList.contains('is-selected'), true);
    assert.equal(picker.minutes[5].attributes.get('aria-selected'), 'true');
    assert.deepEqual(picker.input.events.map(event => [event.type, event.bubbles]), [['input', true], ['change', true]]);
    assert.equal(picker.panel.classList.contains('hidden'), false);
    picker.done.click();
    assert.equal(picker.panel.classList.contains('hidden'), true);
    assert.equal(picker.input.focused, true);
});

test('opening an edit picker reads the current field value after programmatic population', () => {
    const { pickers: [picker] } = render(['07:00']);
    picker.input.value = '17:45';
    picker.input.click();
    assert.equal(picker.hours[17].attributes.get('aria-selected'), 'true');
    assert.equal(picker.minutes[45].classList.contains('is-selected'), true);
    assert.equal(picker.preview.textContent, '17:45');
});

test('invalid restored input is retained without guessing a replacement time', () => {
    const { pickers: [picker] } = render(['01:30 PM']);
    picker.toggle.click();
    assert.equal(picker.preview.textContent, '--:--');
    assert.equal(picker.hours.some(button => button.classList.contains('is-selected')), false);
    assert.equal(picker.minutes.some(button => button.classList.contains('is-selected')), false);
    picker.done.click();
    assert.equal(picker.input.value, '01:30 PM');
});

for (const value of ['00:00', '23:59']) {
    test(`the picker preserves the 24 hour boundary ${value}`, () => {
        const { pickers: [picker] } = render([value]);
        picker.toggle.click();
        assert.equal(picker.preview.textContent, value);
        picker.done.click();
        assert.equal(picker.input.value, value);
    });
}

test('closing an incomplete selection keeps the field empty and reopening resets the pending choice', () => {
    const { pickers: [picker] } = render();
    picker.toggle.click();
    picker.hours[14].click();
    picker.done.click();
    assert.equal(picker.input.value, '');
    picker.toggle.click();
    assert.equal(picker.preview.textContent, '--:--');
});

test('changing a selected hour or minute immediately updates the field and highlight', () => {
    const { pickers: [picker] } = render(['13:30']);
    picker.toggle.click();
    picker.hours[14].click();
    assert.equal(picker.input.value, '14:30');
    assert.equal(picker.hours[13].classList.contains('is-selected'), false);
    assert.equal(picker.hours[14].classList.contains('is-selected'), true);
    picker.minutes[45].click();
    assert.equal(picker.input.value, '14:45');
    assert.equal(picker.preview.textContent, '14:45');
});

test('opening another picker closes the previous one', () => {
    const { pickers: [first, next] } = render(['07:00', '13:30']);
    first.toggle.click();
    next.toggle.click();
    assert.equal(first.panel.classList.contains('hidden'), true);
    assert.equal(first.toggle.attributes.get('aria-expanded'), 'false');
    assert.equal(next.panel.classList.contains('hidden'), false);
    next.toggle.click();
    assert.equal(next.panel.classList.contains('hidden'), true);
});

test('clicks and focus outside close the picker while interactions inside keep it open', () => {
    const { pickers: [picker], fire } = render();
    picker.toggle.click();
    fire('click', picker.hours[13]);
    fire('focusin', picker.minutes[30]);
    assert.equal(picker.panel.classList.contains('hidden'), false);
    fire('click', {});
    assert.equal(picker.panel.classList.contains('hidden'), true);
    picker.toggle.click();
    fire('focusin', {});
    assert.equal(picker.panel.classList.contains('hidden'), true);
});

for (const key of ['Enter', ' ', 'ArrowDown']) {
    test(`${key} opens the time picker from the field without submitting the form`, () => {
        const { pickers: [picker] } = render();
        let prevented = false;
        picker.input.fire('keydown', { key, preventDefault() { prevented = true; } });
        assert.equal(prevented, true);
        assert.equal(picker.panel.classList.contains('hidden'), false);
    });
}

test('Escape closes the time picker and stops the surrounding modal from closing', () => {
    const { pickers: [picker] } = render(['13:30']);
    let prevented = false;
    let stopped = false;
    const event = { key: 'Escape', preventDefault() { prevented = true; }, stopPropagation() { stopped = true; } };
    picker.toggle.click();
    picker.root.fire('keydown', event);
    assert.equal(prevented, true);
    assert.equal(stopped, true);
    assert.equal(picker.panel.classList.contains('hidden'), true);
    assert.equal(picker.input.value, '13:30');
    prevented = stopped = false;
    picker.root.fire('keydown', event);
    assert.equal(prevented, false);
    assert.equal(stopped, false);
});

test('keyboard navigation selects options and stays within each column bounds', () => {
    const { pickers: [picker] } = render();
    picker.toggle.click();
    let prevented = false;
    picker.hours[0].fire('keydown', { key: 'End', preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(picker.hours[23].focused, true);
    assert.equal(picker.preview.textContent, '23:--');
    picker.minutes[0].fire('keydown', { key: 'ArrowUp', preventDefault() {} });
    assert.equal(picker.input.value, '23:00');
    picker.minutes[0].fire('keydown', { key: 'ArrowDown', preventDefault() {} });
    assert.equal(picker.input.value, '23:01');
    picker.hours[23].fire('keydown', { key: 'Home', preventDefault() {} });
    assert.equal(picker.input.value, '00:01');
});
