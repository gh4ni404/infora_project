<x-modal id="modalEditPenugasan" title="Ubah Penugasan Mengajar"
    subtitle="Perbarui pembagian tugas dan masa berlaku penugasan."
    action="{{ route('rombel.penugasan-mengajar.update', old('_penugasan_id', 0)) }}"
    method="PUT" form-id="formEditPenugasan" cancel-btn-id="btnCancelEditPenugasan">
    <x-form-input type="hidden" name="_penugasan_id" id="edit_penugasan_id" />
    <x-form-input type="hidden" name="lock_version" id="edit_lock_version" />
    <x-form-error name="lock_version" />
    @include('rombel.penugasan-mengajar.form', ['inputPrefix' => 'edit'])

    <x-slot:footer>
        <button type="button" class="btn-secondary" id="btnCancelEditPenugasan">Batal</button>
        <button type="submit" class="btn-primary" id="btnSubmitEditPenugasan">Simpan Perubahan</button>
    </x-slot:footer>
</x-modal>
