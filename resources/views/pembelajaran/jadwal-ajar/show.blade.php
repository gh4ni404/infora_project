<x-modal id="modalShowJadwal" title="Detail Jadwal Pelajaran" subtitle="Rincian penugasan, waktu, ruang, dan masa berlaku jadwal.">
    <dl class="form-grid-2col">
        @foreach ([
            'kelas' => 'Kelas',
            'mapel' => 'Mata Pelajaran',
            'guru' => 'Guru Pengampu',
            'hari' => 'Hari',
            'waktu' => 'Waktu',
            'ruangan' => 'Ruang',
            'jumlah_jp' => 'JP pada Slot',
            'jp_per_minggu' => 'Alokasi JP per Minggu',
            'tahun_ajaran' => 'Tahun Ajaran',
            'semester' => 'Semester',
            'masa_berlaku' => 'Masa Berlaku',
            'status' => 'Status',
        ] as $field => $label)
            <div>
                <dt class="form-label">{{ $label }}</dt>
                <dd class="font-semibold text-main" id="show_jadwal_{{ $field }}">-</dd>
            </div>
        @endforeach
    </dl>
    <x-slot:footer>
        <button type="button" class="btn-secondary" id="btnCloseShowJadwal">Tutup</button>
    </x-slot:footer>
</x-modal>
