<x-modal id="modalEditJadwal" title="Ubah Jadwal Pelajaran" subtitle="Perubahan jadwal tidak menulis ulang pertemuan yang sudah dibuka."
    action="{{ route('pembelajaran.jadwal-ajar.update', old('_jadwal_id', 0)) }}" method="PUT"
    form-id="formEditJadwal" cancel-btn-id="btnCancelEditJadwal">
    <x-form-input type="hidden" name="_jadwal_id" id="edit_jadwal_id" />
    <x-form-input type="hidden" name="lock_version" id="edit_lock_version" />
    <x-form-error name="lock_version" />
    @include('pembelajaran.jadwal-ajar.form', ['inputPrefix' => 'edit'])
    <x-slot:footer>
        <button type="button" class="btn-secondary" id="btnCancelEditJadwal">Batal</button>
        <button type="submit" class="btn-primary">Simpan Perubahan</button>
    </x-slot:footer>
</x-modal>
