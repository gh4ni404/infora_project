import QRCode from 'qrcode';

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('qrRegistrationApp');
    if (!root) return;

    const modals = window.InforaModals;
    const studentSelect = document.getElementById('qrRegistrationStudent');
    let cardRequest;
    for (const [id, cancelBtnId] of [
        ['modalRegisterQr', 'cancelRegisterQr'], ['modalQrCard', 'closeQrCard'],
        ['modalQrRegenerate', 'cancelQrRegenerate'], ['modalQrRevoke', 'cancelQrRevoke'],
        ['modalQrRegistrationGuidance', 'closeQrRegistrationGuidance'],
    ]) {
        modals.setup(id, { cancelBtnId });
    }
    function openRegistration() {
        if (studentSelect.options.length === 1 && Number(root.dataset.studentCount) > 0) return;
        modals.open(studentSelect.options.length > 1 ? 'modalRegisterQr' : 'modalQrRegistrationGuidance');
    }

    document.getElementById('openQrRegistration')?.addEventListener('click', openRegistration);
    if (root.dataset.reopen === '1') openRegistration();

    root.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-qr-show], [data-qr-register], [data-qr-regenerate], [data-qr-revoke]');
        if (!button) return;
        if (button.dataset.qrRegister) {
            studentSelect.value = button.dataset.qrRegister;
            openRegistration();
            return;
        }
        if (button.dataset.qrRegenerate || button.dataset.qrRevoke) {
            const regenerate = Boolean(button.dataset.qrRegenerate);
            const prefix = regenerate ? 'qrRegenerate' : 'qrRevoke';
            document.getElementById(`${prefix}Form`).action = button.dataset.qrRegenerate || button.dataset.qrRevoke;
            document.getElementById(`${prefix}Name`).textContent = button.dataset.name;
            document.getElementById(`${prefix}Badge`).textContent = 'QR Murid';
            document.getElementById(`${prefix}Message`).textContent = regenerate ? 'Kode lama akan diganti dengan QR baru.' : 'Kode QR akan dinonaktifkan.';
            document.getElementById(`${prefix}Hint`).textContent = 'Data murid dan riwayat absensi tetap tersimpan.';
            modals.open(regenerate ? 'modalQrRegenerate' : 'modalQrRevoke');
            return;
        }

        const status = document.getElementById('qrCardStatus');
        const preview = document.getElementById('qrCardPreview');
        const download = document.getElementById('downloadQrCard');
        status.textContent = 'Memuat kartu QR...';
        cardRequest?.abort();
        const request = new AbortController();
        cardRequest = request;
        preview.classList.add('hidden');
        download.classList.add('hidden');
        modals.open('modalQrCard');
        try {
            const response = await fetch(button.dataset.qrShow, { headers: { Accept: 'application/json' }, cache: 'no-store', signal: request.signal });
            if (!response.ok) throw new Error('Kartu QR tidak tersedia atau akses ditolak.');
            const student = await response.json();
            const qr = document.createElement('canvas');
            await QRCode.toCanvas(qr, student.qr_code, { width: 360, margin: 4, errorCorrectionLevel: 'M' });
            const card = document.createElement('canvas');
            card.width = 520;
            card.height = 580;
            const context = card.getContext('2d');
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, card.width, card.height);
            context.fillStyle = '#0f172a';
            context.textAlign = 'center';
            context.font = 'bold 22px sans-serif';
            context.fillText(student.school_name, 260, 42, 470);
            context.font = '16px sans-serif';
            context.fillText('KARTU ABSENSI MURID', 260, 72);
            context.drawImage(qr, 80, 90);
            context.font = 'bold 24px sans-serif';
            context.fillText(student.nama_lengkap, 260, 476, 470);
            context.font = '18px sans-serif';
            context.fillText(student.kelas_nama, 260, 510, 470);
            context.fillText(`NIS: ${student.nis || '-'} · NISN: ${student.nisn || '-'}`, 260, 542, 470);
            if (request.signal.aborted) return;
            preview.src = card.toDataURL('image/png');
            preview.alt = `Kartu QR ${student.nama_lengkap}`;
            download.href = preview.src;
            download.download = `QR-${student.nama_lengkap.replace(/[^\p{L}\p{N}-]/gu, '-')}.png`;
            preview.classList.remove('hidden');
            download.classList.remove('hidden');
            status.textContent = 'Simpan kartu ini untuk dicetak atau ditampilkan saat absensi.';
        } catch (error) {
            if (!request.signal.aborted) status.textContent = error.message;
        }
    });
});
