import { beforeEach, test } from 'node:test';
import assert from 'node:assert/strict';
import VoiceGreeter from '../../resources/js/voice-greeter.js';

let announcements;
let cancellations;
beforeEach(() => {
    announcements = [];
    cancellations = 0;
    globalThis.window = { speechSynthesis: {
        getVoices: () => [{ lang: 'id-ID', name: 'Bahasa Indonesia' }],
        addEventListener() {},
        cancel() { cancellations++; },
        speak(utterance) { announcements.push(utterance); },
    } };
    globalThis.SpeechSynthesisUtterance = class { constructor(text) { this.text = text; } };
});

test('QR announcements queue each student name with an Indonesian voice', () => {
    const voice = new VoiceGreeter({ queue: true });
    voice.speak('Aisyah, hadir.');
    voice.speak('Budi, hadir.');
    assert.deepEqual(announcements.map((entry) => entry.text), ['Aisyah, hadir.', 'Budi, hadir.']);
    assert.equal(announcements[0].lang, 'id-ID');
    assert.equal(announcements[0].voice.lang, 'id-ID');
    assert.equal(cancellations, 0);
});

test('the existing face greeting behavior still replaces the previous greeting', () => {
    const voice = new VoiceGreeter();
    voice.speak('Selamat datang, Aisyah.');
    assert.equal(cancellations, 1);
});

test('disabled audio does not announce student names', () => {
    const voice = new VoiceGreeter({ queue: true });
    voice.enabled = false;
    voice.speak('Aisyah, hadir.');
    assert.equal(announcements.length, 0);
});
