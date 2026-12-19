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
    const scanIndicator = document.getElementById('qrScanIndicator');
    const scanForm = document.getElementById('qrScanForm');
    const submitButton = document.getElementById('qrManualSubmit');
    let scanner;
    let busy = false;
    let previousCode = '';
    let previousScanAt = 0;

    window.InforaModals.setup('modalAttendanceSession', { cancelBtnId: 'cancelAttendanceSession' });
    window.InforaModals.setup('modalQrGuidance', { cancelBtnId: 'closeQrGuidance' });
    document.getElementById('openAttendanceSession')?.addEventListener('click', () => {
        const issues = [];
        if (root.dataset.canCreate !== '1') issues.push('Minta administrator memberikan izin Tambah pada menu Scan QR Code.');
        if (Number(root.dataset.classCount) === 0) issues.push('Tambahkan atau aktifkan kelas sekolah melalui Data Kelas.');
        if (Number(root.dataset.subjectCount) === 0) issues.push('Tambahkan atau aktifkan mata pelajaran sekolah melalui Data Mata Pelajaran.');
        if (issues.length) showGuidance(issues, 'Lengkapi Syarat Sesi Pelajaran');
        else window.InforaModals.open('modalAttendanceSession');
    });

    function setScanIndicator(message, state = '') {
        scanIndicator.textContent = message;
        scanIndicator.classList.remove('hidden', 'is-warning', 'is-success', 'is-danger');
        if (state) scanIndicator.classList.add(state);
    }

    function showGuidance(issues, title = 'Lengkapi Syarat Absensi QR') {
        setScanIndicator('Periksa petunjuk', 'is-danger');
        status.textContent = issues[0];
        document.getElementById('modalQrGuidanceTitle').textContent = title;
        const list = document.getElementById('qrGuidanceList');
        list.replaceChildren();
        for (const issue of issues) {
            const item = document.createElement('li');
            item.className = 'guideline-item';
            const bullet = document.createElement('span');
            bullet.className = 'guideline-bullet';
            const text = document.createElement('div');
            text.textContent = issue;
            item.append(bullet, text);
            list.append(item);
        }
        window.InforaModals.open('modalQrGuidance');
    }

    function canRecord() {
        const issues = [];
        if (root.dataset.canCreate !== '1') {
            issues.push('Minta administrator memberikan izin Tambah pada menu Scan QR Code untuk mencatat absensi.');
        }
        if (Number(root.dataset.qrCount) === 0) {
            issues.push('Daftarkan QR murid aktif melalui Konfigurasi Sekolah → Pendaftaran Kode QR, lalu muat ulang halaman ini.');
        }
        if (root.dataset.cakupan === 'pelajaran') {
            if (!root.dataset.sesiId) {
                issues.push('Pilih Sesi Pelajaran di bagian filter. Jika belum tersedia, klik Buat Sesi Pelajaran dan lengkapi kelas, mata pelajaran, tanggal, serta jam.');
                if (Number(root.dataset.classCount) === 0) issues.push('Tambahkan atau aktifkan kelas sekolah melalui Data Kelas.');
                if (Number(root.dataset.subjectCount) === 0) issues.push('Tambahkan atau aktifkan mata pelajaran sekolah melalui Data Mata Pelajaran.');
            } else {
                if (root.dataset.sesiStatus !== 'dibuka') issues.push('Pilih pertemuan yang sudah dibuka dan belum dibatalkan.');
                if (Date.now() < Number(root.dataset.sesiStart)) issues.push('Sesi pelajaran belum dimulai. Tunggu jam mulai sesi atau pilih sesi yang sedang berlangsung.');
                if (Date.now() > Number(root.dataset.sesiEnd)) issues.push('Sesi pelajaran sudah selesai. Pilih atau buat sesi yang sedang berlangsung.');
            }
        }
        if (root.dataset.cakupan === 'harian' && root.dataset.isToday !== '1') {
            issues.push('Ubah Tanggal Rekap ke hari ini untuk mencatat absensi harian.');
        }
        if (issues.length) showGuidance(issues);
        return issues.length === 0;
    }

    async function record(code, fromUsb = false) {
        if (busy || (!fromUsb && window.InforaModals.isOpen('modalQrGuidance')) || !canRecord()) return;
        if (!code) {
            showGuidance(['Pindai kartu QR murid dengan scanner USB atau isi Kode QR sebelum menekan Catat Absensi.']);
            return;
        }
        if (!fromUsb && code === previousCode && Date.now() - previousScanAt < 5000) return;
        previousCode = code;
        previousScanAt = Date.now();
        busy = true;
        submitButton.disabled = true;
        scanForm.setAttribute('aria-busy', 'true');
        setScanIndicator('QR terbaca · Mencatat absensi...', 'is-warning');
        status.textContent = 'QR terbaca. Sedang mencatat kehadiran...';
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
            if (response.status === 419 || response.status === 401 || response.redirected) {
                showGuidance(['Sesi login telah berakhir. Muat ulang halaman dan masuk kembali sebelum mencatat absensi.'], 'Sesi Login Berakhir');
                return;
            }
            if (response.status === 403) {
                showGuidance(['Akses mencatat absensi ditolak. Minta administrator memeriksa izin Tambah pada menu Scan QR Code.'], 'Akses Ditolak');
                return;
            }
            if (response.status >= 500) {
                showGuidance(['Terjadi gangguan saat menyimpan absensi. Coba kembali; jika tetap gagal, hubungi administrator dengan waktu kejadian.'], 'Absensi Gagal Dicatat');
                return;
            }
            const data = await response.json();
            if (!response.ok) {
                const issues = Object.values(data.errors || {}).flat();
                if (!issues.length) issues.push(data.message || 'Absensi gagal dicatat.');
                if (data.errors?.qr_code) issues.push('Gunakan kartu dari Pendaftaran Kode QR yang masih aktif. Untuk absen pulang, catat absen masuk terlebih dahulu; untuk pelajaran, pastikan murid peserta sesi.');
                if (data.errors?.sesi_id || data.errors?.tanggal) issues.push('Pilih sesi yang dibuka pada rentang jamnya dan periksa Kalender Akademik untuk tanggal libur KBM.');
                showGuidance(issues, 'Absensi Gagal Dicatat');
                return;
            }
            status.textContent = data.message;
            setScanIndicator(data.already_recorded ? 'Sudah tercatat' : 'Absensi tercatat', 'is-success');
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
            showGuidance(['Absensi belum dapat dikonfirmasi. Periksa koneksi internet, lalu coba kembali. Jika tetap gagal, muat ulang halaman atau hubungi administrator.'], 'Absensi Gagal Dicatat');
        } finally {
            busy = false;
            submitButton.disabled = false;
            scanForm.setAttribute('aria-busy', 'false');
            codeInput.value = '';
            if (fromUsb && !window.InforaModals.isOpen('modalQrGuidance')) codeInput.focus();
        }
    }

    scanForm.addEventListener('submit', (event) => {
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
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                showGuidance(['Buka aplikasi melalui HTTPS atau localhost agar browser dapat mengakses kamera.', 'Gunakan scanner USB pada kolom Kode QR jika kamera belum tersedia.'], 'Kamera Belum Dapat Digunakan');
                startButton.disabled = false;
                return;
            }
            video.classList.remove('hidden');
            scanner ??= new QrScanner(video, (result) => record(result.data), {
                returnDetailedScanResult: true,
                preferredCamera: 'environment',
                maxScansPerSecond: 5,
                highlightScanRegion: true,
                highlightCodeOutline: true,
            });
            await scanner.start();
            document.getElementById('qrCameraPlaceholder').classList.add('hidden');
            cameraStatus.textContent = 'Kamera Aktif';
            setScanIndicator('Mencari QR...');
            stopButton.disabled = false;
            status.textContent = 'Arahkan kartu QR ke kamera.';
            const cameras = await QrScanner.listCameras(true);
            cameraSelect.replaceChildren();
            for (const camera of cameras) cameraSelect.add(new Option(camera.label, camera.id));
        } catch (error) {
            scanner?.stop();
            video.classList.add('hidden');
            document.getElementById('qrCameraPlaceholder').classList.remove('hidden');
            cameraStatus.textContent = 'Kamera Nonaktif';
            startButton.disabled = false;
            stopButton.disabled = true;
            showGuidance(['Kamera tidak dapat dibuka. Izinkan akses Kamera pada pengaturan situs di browser.', 'Pastikan kamera terpasang dan tidak sedang dipakai aplikasi lain, lalu klik Mulai Kamera kembali.', 'Gunakan scanner USB pada kolom Kode QR bila kamera tetap tidak tersedia.'], 'Kamera Belum Dapat Digunakan');
        }
    });
    stopButton.addEventListener('click', () => {
        scanner.stop();
        scanIndicator.classList.add('hidden');
        video.classList.add('hidden');
        document.getElementById('qrCameraPlaceholder').classList.remove('hidden');
        cameraStatus.textContent = 'Kamera Nonaktif';
        startButton.disabled = false;
        stopButton.disabled = true;
    });
    cameraSelect.addEventListener('change', async () => {
        try { await scanner.setCamera(cameraSelect.value); }
        catch (error) { showGuidance(['Kamera tidak dapat diganti. Pastikan kamera yang dipilih terpasang dan izin browser diberikan, lalu hentikan dan mulai kamera kembali.'], 'Kamera Tidak Dapat Diganti'); }
    });
    document.getElementById('qrVoiceToggle').addEventListener('click', (event) => {
        if (!('speechSynthesis' in window)) {
            showGuidance(['Browser ini belum mendukung penyebutan nama. Gunakan browser yang mendukung suara, seperti Chrome atau Edge, lalu coba Tes Suara.'], 'Suara Belum Tersedia');
            return;
        }
        voice.enabled = !voice.enabled;
        const button = event.currentTarget;
        button.setAttribute('aria-pressed', String(voice.enabled));
        button.querySelector('span').textContent = voice.enabled ? 'Suara Aktif' : 'Suara Mati';
        if (!voice.enabled) window.speechSynthesis?.cancel();
        else voice.unlock();
    });
    document.getElementById('qrVoiceTest').addEventListener('click', () => {
        if (!('speechSynthesis' in window)) {
            showGuidance(['Browser ini belum mendukung penyebutan nama. Gunakan browser yang mendukung suara, seperti Chrome atau Edge.'], 'Suara Belum Tersedia');
            return;
        }
        if (!voice.enabled) {
            showGuidance(['Klik Suara Mati untuk mengaktifkan suara, lalu klik Tes Suara kembali.'], 'Aktifkan Suara');
            return;
        }
        voice.unlock();
        voice.speak('Tes suara absensi. Nama murid akan disebutkan setelah kehadiran dicatat.');
    });
    window.addEventListener('pagehide', () => {
        scanner?.destroy();
        window.speechSynthesis?.cancel();
    });

    if (root.dataset.reopen === '1') {
        window.hasValidationErrors = true;
        window.InforaModals.reopenOnError({ create: 'modalAttendanceSession' });
    } else if (root.dataset.error) {
        showGuidance([root.dataset.error, 'Periksa izin akun dan kelengkapan isian, lalu coba kembali.']);
    } else {
        canRecord();
    }
});
