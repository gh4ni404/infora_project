<x-modal id="modalCreateJadwal" title="Tambah Jadwal Pelajaran" subtitle="Susun slot mingguan berdasarkan penugasan mengajar."
    action="{{ route('pembelajaran.jadwal-ajar.store') }}" form-id="formCreateJadwal" cancel-btn-id="btnCancelCreateJadwal">
    @include('pembelajaran.jadwal-ajar.form', ['inputPrefix' => 'create'])
    <x-slot:footer>
        <button type="button" class="btn-secondary" id="btnCancelCreateJadwal">Batal</button>
        <button type="submit" class="btn-primary">Simpan</button>
    </x-slot:footer>
</x-modal>
