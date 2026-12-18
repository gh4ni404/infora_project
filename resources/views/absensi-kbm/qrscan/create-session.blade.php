<x-modal id="modalAttendanceSession" title="Buat Sesi Pelajaran" subtitle="Tentukan kelas, mata pelajaran, dan jam pemindaian" :action="route('absensi-kbm.qrscan.sesi.store')" method="POST">
    @if ($errors->any())
        <x-status-banner type="warning" title="Lengkapi Syarat Sesi Pelajaran">
            <ul>
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
            Perbaiki isian yang ditandai. Pastikan kelas dan mata pelajaran aktif, jam selesai setelah jam mulai, serta tanggal dan waktu sesuai Kalender Akademik dan jadwal pelajaran.
        </x-status-banner>
    @endif
    <div class="form-grid-2col">
        <x-form-select name="kelas_id" label="Kelas" placeholder="Pilih kelas" :options="$kelasList->pluck('nama', 'id')" required />
        <x-form-select name="mapel_id" label="Mata Pelajaran" placeholder="Pilih mata pelajaran" :options="$mapelList->pluck('nama', 'id')" required />
        <x-form-input name="tanggal" type="date" label="Tanggal" :value="$tanggal" required />
        <x-form-input name="jam_mulai" type="time" label="Jam Mulai" :value="now()->format('H:i')" required />
        <x-form-input name="jam_selesai" type="time" label="Jam Selesai" :value="now()->addHour()->format('H:i')" required />
    </div>
    <x-slot:footer>
        <button type="button" class="btn-secondary" id="cancelAttendanceSession">Batal</button>
        <x-crud-button action="create" type="submit" text="Buat Sesi" />
    </x-slot:footer>
</x-modal>
