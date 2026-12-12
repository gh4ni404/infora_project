@extends('layouts.app')

@section('content')
    <x-page-header title="Mapping Rombel">
        <x-slot:subtitle>Pilih kelas, lalu tentukan murid yang masuk ke kelas tersebut &ndash; {{ $selectedSchool?->name }}</x-slot:subtitle>
        <x-slot:actions>
            @if ($selectedKelas)
                <x-crud-button action="edit" type="submit" form="formMappingRombel" id="btnSaveMappingRombel"
                    icon="save" text="Simpan Mapping" />
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-alert type="success" />
    <x-alert type="error" />
    <x-alert type="validation" />

    <form method="GET" action="{{ route('rombel.mapping-rombel.index') }}" class="card-surface card-body">
        <x-form-select name="kelas_id" id="mappingKelas" label="Kelas Tujuan" placeholder="Pilih kelas..."
            :selected="$selectedKelas?->id"
            :options="$kelasList->mapWithKeys(fn ($kelas) => [$kelas->id => $kelas->nama.' — '.$kelas->tahunAjaran?->tahun])"
            onchange="this.form.submit()" />
    </form>

    @if ($selectedKelas)
        <x-status-banner type="info" title="Atur anggota {{ $selectedKelas->nama }}">
            Murid yang tercentang akan masuk ke kelas ini. Melepas centang anggota kelas ini akan menjadikannya tanpa kelas.
            Memilih murid dari kelas lain akan memindahkannya setelah mapping disimpan. Data murid nonaktif tetap dipertahankan.
        </x-status-banner>

        <form method="POST" action="{{ route('rombel.mapping-rombel.update') }}" id="formMappingRombel">
            @csrf
            @method('PATCH')
            <x-form-input type="hidden" name="kelas_id" :value="$selectedKelas->id" />
        </form>

        <x-data-table id="mappingMuridTable" title="Pilih Murid">
            <x-slot:toolbar>
                <div class="page-actions">
                    <span class="table-cell-bold">Pilih Murid</span>
                    <span class="badge badge-primary" role="status"><span id="mappingSelectedCount">{{ count($selectedMuridIds) }}</span> murid dipilih</span>
                </div>
                <x-form-input type="search" name="pencarian_murid" id="mappingMuridSearch"
                    placeholder="Cari nama, NIS, atau NISN..." aria-label="Cari murid" group-class="toolbar-search-box" />
            </x-slot:toolbar>
            <thead>
                <tr>
                    <th>
                        <x-form-checkbox name="pilih_semua" id="mappingSelectAll" label="Pilih Semua"
                            :disabled="! auth()->user()->canAccessRoute('edit')" />
                    </th>
                    <th>NIS</th>
                    <th>NISN</th>
                    <th>Kelas Saat Ini</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($murids as $murid)
                    <tr data-murid-row data-search="{{ $murid->nama_lengkap.' '.$murid->nis.' '.$murid->nisn }}">
                        <td>
                            <x-form-checkbox name="murid_ids[]" id="mappingMurid{{ $murid->id }}" :value="$murid->id"
                                :label="$murid->nama_lengkap" :checked="in_array($murid->id, $selectedMuridIds)"
                                form="formMappingRombel" data-murid-checkbox
                                :disabled="! auth()->user()->canAccessRoute('edit')" />
                        </td>
                        <td>{{ $murid->nis ?: '-' }}</td>
                        <td>{{ $murid->nisn ?: '-' }}</td>
                        <td>{{ $murid->kelas?->nama ?: 'Tanpa Kelas' }}</td>
                    </tr>
                @empty
                    <x-empty-state icon="users" colspan="4" text="Belum ada murid aktif pada sekolah ini." />
                @endforelse
                <tr id="mappingSearchEmpty" hidden>
                    <td colspan="4">Tidak ada murid yang cocok dengan pencarian.</td>
                </tr>
            </tbody>
        </x-data-table>
    @elseif ($kelasList->isEmpty())
        <x-empty-state icon="school" title="Belum Ada Kelas Aktif" :colspan="0" text="Tambahkan atau aktifkan data kelas terlebih dahulu untuk melakukan mapping rombel." />
    @else
        <x-empty-state icon="users" title="Pilih Kelas Tujuan" :colspan="0" text="Daftar murid akan tampil setelah kelas dipilih." />
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const table = document.getElementById('mappingMuridTable');
            if (!table) {
                return;
            }

            const rows = [...table.querySelectorAll('[data-murid-row]')];
            const selectAll = document.getElementById('mappingSelectAll');
            const search = document.getElementById('mappingMuridSearch');
            const count = document.getElementById('mappingSelectedCount');
            const empty = document.getElementById('mappingSearchEmpty');

            function updateSelection() {
                const visibleCheckboxes = rows.filter(row => !row.hidden).map(row => row.querySelector('[data-murid-checkbox]'));
                const selectedVisible = visibleCheckboxes.filter(checkbox => checkbox.checked).length;
                selectAll.checked = visibleCheckboxes.length > 0 && selectedVisible === visibleCheckboxes.length;
                selectAll.indeterminate = selectedVisible > 0 && selectedVisible < visibleCheckboxes.length;
                count.textContent = rows.filter(row => row.querySelector('[data-murid-checkbox]').checked).length;
            }

            search.addEventListener('input', function () {
                const query = search.value.trim().toLocaleLowerCase('id');
                rows.forEach(row => { row.hidden = !row.dataset.search.toLocaleLowerCase('id').includes(query); });
                empty.hidden = rows.length === 0 || rows.some(row => !row.hidden);
                updateSelection();
            });
            selectAll.addEventListener('change', function () {
                rows.filter(row => !row.hidden).forEach(row => {
                    row.querySelector('[data-murid-checkbox]').checked = selectAll.checked;
                });
                updateSelection();
            });
            table.addEventListener('change', updateSelection);
            updateSelection();
        });
    </script>
@endpush
