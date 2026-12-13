<x-modal id="modalChangeSesi" title="Ubah Pertemuan" subtitle="Pembatalan dan penggantian tetap menyimpan riwayat pertemuan asal."
    action="{{ route('pembelajaran.jadwal-ajar.sesi.update', old('_sesi_id', 0)) }}" method="PATCH"
    form-id="formChangeSesi" cancel-btn-id="btnCancelChangeSesi">
    <x-form-input type="hidden" name="_sesi_id" id="change_sesi_id" />
    <x-form-select name="tindakan" id="change_tindakan" label="Tindakan" :options="['batal' => 'Batalkan Pertemuan', 'ganti' => 'Rencanakan Pertemuan Pengganti']" required />
    <x-form-textarea name="alasan_perubahan" id="change_alasan_perubahan" label="Alasan Perubahan" maxlength="1000" rows="2" required />
    <div id="replacementFields" class="form-grid-2col hidden">
        <x-form-input name="tanggal" id="change_tanggal" label="Tanggal Pengganti" type="date" />
        <x-form-select name="gtk_id" id="change_gtk_id" label="Guru Pelaksana" placeholder="Pilih guru"
            :options="$gtks->mapWithKeys(fn ($gtk) => [$gtk->id => $gtk->nama_lengkap])" />
        <x-time-picker name="jam_mulai" id="change_jam_mulai" label="Jam Mulai" />
        <x-time-picker name="jam_selesai" id="change_jam_selesai" label="Jam Selesai" />
        <x-form-input name="ruangan" id="change_ruangan" label="Ruang" maxlength="100" list="ruanganJadwal" />
    </div>
    <x-slot:footer>
        <button type="button" class="btn-secondary" id="btnCancelChangeSesi">Batal</button>
        <button type="submit" class="btn-primary">Simpan Perubahan</button>
    </x-slot:footer>
</x-modal>
