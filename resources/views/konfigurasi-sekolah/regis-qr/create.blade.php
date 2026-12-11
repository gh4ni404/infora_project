<x-modal id="modalRegisterQr" title="Daftarkan QR Murid" subtitle="Pilih peserta didik yang belum memiliki QR" :action="route('konfigurasi-sekolah.regis-qr.store')" method="POST">
    <x-form-select name="murid_id" id="qrRegistrationStudent" label="Peserta Didik" placeholder="Pilih murid" :options="$muridOptions->mapWithKeys(fn ($murid) => [$murid->id => $murid->nama_lengkap . ' · ' . ($murid->nis ?: '-')])" required />
    <x-slot:footer>
        <button type="button" class="btn-secondary" id="cancelRegisterQr">Batal</button>
        <x-crud-button action="create" type="submit" text="Daftarkan QR" icon="qr-code" />
    </x-slot:footer>
</x-modal>
