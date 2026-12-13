<x-form-input type="hidden" name="school_id" :id="$inputPrefix . '_school_id'" :value="$schoolId" />
<x-form-select name="penugasan_mengajar_id" :id="$inputPrefix . '_penugasan_mengajar_id'" label="Penugasan Mengajar"
    placeholder="Pilih guru, kelas, dan mata pelajaran"
    :options="$penugasans->mapWithKeys(fn ($penugasan) => [$penugasan->id => $penugasan->gtk->nama_lengkap . ' — ' . $penugasan->kelas->nama . ' — ' . $penugasan->mapel->nama . ' (' . $penugasan->tahunAjaran->tahun . ' / ' . $penugasan->semester->label_semester . ')'])"
    :option-attributes="$penugasans->mapWithKeys(fn ($penugasan) => [$penugasan->id => [
        'data-mulai' => $penugasan->tanggal_mulai->toDateString(), 'data-selesai' => $penugasan->tanggal_selesai->toDateString(),
        'data-ruangan' => $penugasan->kelas->ruangan, 'data-jp' => $penugasan->jp_per_minggu,
    ]])->all()" required />
    <x-form-input name="ruangan" :id="$inputPrefix . '_ruangan'" label="Ruang Kelas" disabled placeholder="Pilih penugasan terlebih dahulu" hint="Otomatis dari ruangan kelas pada Penugasan Mengajar. Lengkapi melalui Data Kelas." />
<div class="form-grid-2col">
    <x-form-select name="hari" :id="$inputPrefix . '_hari'" label="Hari" :options="$hariList" required />
    <x-form-input name="jumlah_jp" :id="$inputPrefix . '_jumlah_jp'" label="Jumlah JP pada Slot" type="number" min="1" max="255"
        required />
    <x-time-picker name="jam_mulai" :id="$inputPrefix . '_jam_mulai'" label="Jam Mulai" required />
    <x-time-picker name="jam_selesai" :id="$inputPrefix . '_jam_selesai'" label="Jam Selesai" required />
    <x-form-input name="tanggal_mulai" :id="$inputPrefix . '_tanggal_mulai'" label="Berlaku Mulai" type="date" required />
    <x-form-input name="tanggal_selesai" :id="$inputPrefix . '_tanggal_selesai'" label="Berlaku Sampai" type="date" required />
    <x-form-checkbox name="is_active" :id="$inputPrefix . '_is_active'" label="Jadwal aktif" :checked="true" />
</div>
