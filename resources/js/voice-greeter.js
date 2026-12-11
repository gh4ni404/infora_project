export default class VoiceGreeter {
    constructor({ queue = false } = {}) {
        this.queue = queue;
        this.enabled = true;
        this.audioCtx = null;
        this.selectedVoice = null;
        this.loadIndonesianVoice();

        if ('speechSynthesis' in window && typeof window.speechSynthesis.addEventListener === 'function') {
            window.speechSynthesis.addEventListener('voiceschanged', () => this.loadIndonesianVoice());
        }
    }

    loadIndonesianVoice() {
        if (!('speechSynthesis' in window)) return;
        const voices = window.speechSynthesis.getVoices() || [];
        this.selectedVoice =
            voices.find((v) => v.lang && v.lang.toLowerCase() === 'id-id') ||
            voices.find((v) => v.lang && v.lang.toLowerCase().startsWith('id')) ||
            voices.find((v) => v.name && v.name.toLowerCase().includes('indonesia')) ||
            null;
    }

    unlock() {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx && !this.audioCtx) {
                this.audioCtx = new AudioCtx();
            }
            if (this.audioCtx && this.audioCtx.state === 'suspended') {
                this.audioCtx.resume();
            }
        } catch (_) {
            // AudioContext opsional
        }
        this.loadIndonesianVoice();
    }

    playChime(variant = 'success') {
        if (!this.enabled) return;

        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            if (!this.audioCtx) {
                this.audioCtx = new AudioCtx();
            }
            if (this.audioCtx.state === 'suspended') {
                this.audioCtx.resume();
            }

            const now = this.audioCtx.currentTime;
            const freqs = variant === 'success' ? [523.25, 659.25] : [440, 440];

            freqs.forEach((freq, idx) => {
                const osc = this.audioCtx.createOscillator();
                const gain = this.audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.11);

                gain.gain.setValueAtTime(0.001, now + idx * 0.11);
                gain.gain.exponentialRampToValueAtTime(0.14, now + idx * 0.11 + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.11 + 0.24);

                osc.connect(gain);
                gain.connect(this.audioCtx.destination);
                osc.start(now + idx * 0.11);
                osc.stop(now + idx * 0.11 + 0.25);
            });
        } catch (_) {
            // Abaikan bila audio diblokir browser
        }
    }

    speak(text, chimeVariant = 'success') {
        if (!this.enabled) return;

        this.playChime(chimeVariant);

        if (!('speechSynthesis' in window)) return;
        this.loadIndonesianVoice();

        try {
            if (!this.queue) window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'id-ID';
            if (this.selectedVoice) {
                utterance.voice = this.selectedVoice;
            }
            utterance.rate = 0.98;
            utterance.pitch = 1.02;
            utterance.volume = 1;
            window.speechSynthesis.speak(utterance);
        } catch (_) {
            // Abaikan error speechSynthesis
        }
    }
}
