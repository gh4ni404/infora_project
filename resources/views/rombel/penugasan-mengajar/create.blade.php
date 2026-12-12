<x-modal id="modalCreatePenugasan" title="Tambah Penugasan Mengajar"
    subtitle="Tetapkan guru pengampu, kelas, mata pelajaran, dan masa berlaku."
    action="{{ route('rombel.penugasan-mengajar.store') }}"
    form-id="formCreatePenugasan" cancel-btn-id="btnCancelCreatePenugasan">
    @include('rombel.penugasan-mengajar.form', ['inputPrefix' => 'create'])
</x-modal>
