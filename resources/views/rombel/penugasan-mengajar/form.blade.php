<x-form-input type="hidden" name="school_id" :value="$selectedSchoolId" />
<div class="form-section-label">Periode Penugasan</div>
<div class="form-grid-2col">
    <x-form-select name="tahun_ajaran_id" :id="$inputPrefix . '_tahun_ajaran_id'" label="Tahun Ajaran"
        placeholder="Pilih tahun ajaran" :selected="$selectedTahunAjaranId ?: null"
        :options="$tahunAjarans->mapWithKeys(fn ($tahun) => [$tahun->id => $tahun->tahun])" required />
    <x-form-select name="semester_id" :id="$inputPrefix . '_semester_id'" label="Semester"
        placeholder="Pilih semester" :selected="$selectedSemesterId ?: null"
        :options="$semesters->mapWithKeys(fn ($semester) => [$semester->id => $semester->label_semester])"
        :option-attributes="$semesters->mapWithKeys(fn ($semester) => [$semester->id => [
            'data-tahun' => $semester->tahun_ajaran_id,
            'data-mulai' => $semester->tanggal_mulai->toDateString(),
            'data-selesai' => $semester->tanggal_selesai->toDateString(),
            'data-aktif' => $semester->is_active ? '1' : '0',
        ]])->all()" required />
</div>

<div class="form-section-label">Guru, Kelas, dan Mata Pelajaran</div>
<div class="form-grid-2col">
    <x-form-select name="gtk_id" :id="$inputPrefix . '_gtk_id'" label="Guru Pengampu"
        placeholder="Pilih guru" :options="$gtks->mapWithKeys(fn ($gtk) => [
            $gtk->id => $gtk->nama_bergelar . ($gtk->is_active ? '' : ' [Nonaktif]'),
        ])" required />
    <x-form-select name="kelas_id" :id="$inputPrefix . '_kelas_id'" label="Kelas / Rombel"
        placeholder="Pilih kelas" :options="$kelasList->mapWithKeys(fn ($kelas) => [
            $kelas->id => $kelas->nama . ($kelas->is_active ? '' : ' [Nonaktif]'),
        ])"
        :option-attributes="$kelasList->mapWithKeys(fn ($kelas) => [
            $kelas->id => ['data-tahun' => $kelas->tahun_ajaran_id],
        ])->all()" required />
    <x-form-select name="mapel_id" :id="$inputPrefix . '_mapel_id'" label="Mata Pelajaran"
        placeholder="Pilih mata pelajaran" :options="$mapels->mapWithKeys(fn ($mapel) => [
            $mapel->id => $mapel->nama . ($mapel->is_active ? '' : ' [Nonaktif]'),
        ])"
        :option-attributes="$mapels->mapWithKeys(fn ($mapel) => [
            $mapel->id => ['data-beban-jam' => $mapel->beban_jam],
        ])->all()" required />
    <x-form-input name="jp_per_minggu" :id="$inputPrefix . '_jp_per_minggu'" label="JP per Minggu"
        type="number" min="1" max="255" required
        hint="Terisi otomatis dari beban jam mata pelajaran dan dapat disesuaikan dengan pembagian tugas." />
</div>

<div class="form-section-label">Masa Berlaku</div>
<div class="form-grid-2col">
    <x-form-input name="tanggal_mulai" :id="$inputPrefix . '_tanggal_mulai'" label="Tanggal Mulai" type="date" required />
    <x-form-input name="tanggal_selesai" :id="$inputPrefix . '_tanggal_selesai'" label="Tanggal Selesai" type="date" required />
</div>
<x-form-textarea name="keterangan" :id="$inputPrefix . '_keterangan'" label="Keterangan"
    maxlength="1000" rows="2" placeholder="Catatan pembagian tugas mengajar (opsional)." />
<x-form-checkbox name="is_active" :id="$inputPrefix . '_is_active'" label="Penugasan aktif" :checked="true"
    hint="Nonaktifkan penugasan yang sudah tidak digunakan. Riwayat periode tetap tersimpan." />
