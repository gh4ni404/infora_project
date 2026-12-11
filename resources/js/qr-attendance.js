import QrScanner from 'qr-scanner';
import VoiceGreeter from './voice-greeter';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('qrAttendanceApp');
    if (!root) return;

    const voice = new VoiceGreeter({ queue: true });
    const video = document.getElementById('qrCamera');
    const status = document.getElementById('qrScanStatus');
    const cameraStatus = document.getElementById('qrCameraStatus');
    const codeInput = document.getElementById('qrManualCode');
    const startButton = document.getElementById('qrCameraStart');
    const stopButton = document.getElementById('qrCameraStop');
    const cameraSelect = document.getElementById('qrCameraSelect');
    const scanner = new QrScanner(video, (result) => record(result.data), {
        returnDetailedScanResult: true,
        preferredCamera: 'environment',
        maxScansPerSecond: 5,
    });
    let busy = false;
    let previousCode = '';
    let previousScanAt = 0;

    window.InforaModals.setup('modalAttendanceSession', { cancelBtnId: 'cancelAttendanceSession' });
    document.getElementById('openAttendanceSession')?.addEventListener('click', () => window.InforaModals.open('modalAttendanceSession'));

    function canRecord() {
        if (root.dataset.canCreate !== '1') {
            status.textContent = 'Anda tidak memiliki izin mencatat absensi.';
            return false;
        }
        if (root.dataset.cakupan === 'pelajaran' && !root.dataset.sesiId) {
            status.textContent = 'Pilih sesi pelajaran terlebih dahulu.';
            return false;
        }
        if (root.dataset.cakupan === 'harian' && root.dataset.isToday !== '1') {
            status.textContent = 'Pilih tanggal hari ini untuk mencatat absensi harian.';
            return false;
        }
        return true;
    }

    async function record(code, fromUsb = false) {
        if (busy || !canRecord()) return;
        if (!fromUsb && code === previousCode && Date.now() - previousScanAt < 5000) return;
        previousCode = code;
        previousScanAt = Date.now();
        busy = true;
        status.textContent = 'Mencatat kehadiran...';
        try {
            const response = await fetch(root.dataset.storeUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json', 'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    qr_code: code, cakupan: root.dataset.cakupan,
                    mode: document.getElementById('qrDailyMode')?.value,
                    jam_batas_masuk: document.getElementById('qrCutoff')?.value || null,
                    sesi_id: root.dataset.sesiId || null,
                }),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Absensi gagal dicatat.');
            status.textContent = data.message;
            document.getElementById('qrWelcomeName').textContent = data.attendance.nama_lengkap;
            document.getElementById('qrWelcomeClass').textContent = data.attendance.kelas_nama;
            document.getElementById('qrPresentCount').textContent = data.recorded_count;
            document.getElementById('qrAbsentCount').textContent = Math.max(0, Number(root.dataset.total) - data.recorded_count);
            const rows = document.getElementById('qrAttendanceRows');
            rows.querySelector('[data-empty]')?.remove();
            let row = rows.querySelector(`[data-attendance-id="${Number(data.attendance.id)}"]`);
            if (!row) {
                row = document.getElementById('qrAttendanceRowTemplate').content.firstElementChild.cloneNode(true);
                row.dataset.attendanceId = data.attendance.id;
            }
            for (const cell of row.querySelectorAll('[data-field]')) cell.textContent = data.attendance[cell.dataset.field] ?? '-';
            rows.prepend(row);
            if (rows.children.length > 15) rows.lastElementChild.remove();
            if (!data.already_recorded) voice.speak(data.greeting);
        } catch (error) {
            status.textContent = error.message;
        } finally {
            busy = false;
            codeInput.value = '';
            if (fromUsb) codeInput.focus();
        }
    }

    document.getElementById('qrScanForm').addEventListener('submit', (event) => {
        event.preventDefault();
        voice.unlock();
        record(codeInput.value.trim(), true);
    });
    document.getElementById('qrDailyMode')?.addEventListener('change', () => { previousCode = ''; });
    startButton?.addEventListener('click', async () => {
        if (!canRecord()) return;
        voice.unlock();
        startButton.disabled = true;
        try {
            await scanner.start();
            video.classList.remove('hidden');
            document.getElementById('qrCameraPlaceholder').classList.add('hidden');
            cameraStatus.textContent = 'Kamera Aktif';
            stopButton.disabled = false;
            status.textContent = 'Arahkan kartu QR ke kamera.';
            const cameras = await QrScanner.listCameras(true);
            cameraSelect.replaceChildren();
            for (const camera of cameras) cameraSelect.add(new Option(camera.label, camera.id));
        } catch (error) {
            startButton.disabled = false;
            status.textContent = `Kamera tidak dapat dibuka. Periksa izin kamera dan HTTPS. ${error.message || error}`;
        }
    });
    stopButton.addEventListener('click', () => {
        scanner.stop();
        video.classList.add('hidden');
        document.getElementById('qrCameraPlaceholder').classList.remove('hidden');
        cameraStatus.textContent = 'Kamera Nonaktif';
        startButton.disabled = false;
        stopButton.disabled = true;
    });
    cameraSelect.addEventListener('change', async () => {
        try { await scanner.setCamera(cameraSelect.value); }
        catch (error) { status.textContent = `Kamera tidak dapat diganti: ${error.message || error}`; }
    });
    document.getElementById('qrVoiceToggle').addEventListener('click', (event) => {
        voice.enabled = !voice.enabled;
        const button = event.currentTarget;
        button.setAttribute('aria-pressed', String(voice.enabled));
        button.querySelector('span').textContent = voice.enabled ? 'Suara Aktif' : 'Suara Mati';
        if (!voice.enabled) window.speechSynthesis?.cancel();
        else voice.unlock();
    });
    document.getElementById('qrVoiceTest').addEventListener('click', () => {
        voice.unlock();
        voice.speak('Tes suara absensi. Nama murid akan disebutkan setelah kehadiran dicatat.');
    });
    window.addEventListener('pagehide', () => {
        scanner.destroy();
        window.speechSynthesis?.cancel();
    });
});
