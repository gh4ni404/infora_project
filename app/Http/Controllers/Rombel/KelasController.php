<?php

namespace App\Http\Controllers\Rombel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rombel\ImportKelasRequest;
use App\Http\Requests\Rombel\StoreKelasRequest;
use App\Http\Requests\Rombel\UpdateKelasRequest;
use App\Models\Gtk;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\PenugasanMengajar;
use App\Models\TahunAjaran;
use App\Models\Tingkatan;
use App\Services\SpreadsheetService;
use App\Support\TextFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as RowValidator;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KelasController extends Controller
{
    /**
     * Tampilkan daftar rombongan belajar / kelas beserta kartu metrik dan filter.
     */
    public function index(Request $request): View
    {
        // 1 & 2. Tentukan sekolah terpilih (konsisten dengan arsitektur multi-tenancy)
        [$selectedSchool, $selectedSchoolId, $schools] = $this->resolveSchoolContext($request);

        // Ambil daftar seluruh tahun ajaran untuk sekolah terpilih
        $tahunAjarans = TahunAjaran::query()
            ->where('school_id', $selectedSchoolId)
            ->orderByDesc('tahun')
            ->get();

        $activeTahunAjaran = $tahunAjarans->firstWhere('is_active', true) ?? $tahunAjarans->first();

        // Filter Tahun Ajaran: default mengacu pada Tahun Ajaran yang aktif
        $selectedTahunAjaranId = null;
        if ($request->has('tahun_ajaran_id')) {
            $rawTa = $request->query('tahun_ajaran_id');
            if ($rawTa !== 'semua' && $rawTa !== '' && is_numeric($rawTa)) {
                $selectedTahunAjaranId = (int) $rawTa;
            }
        } else {
            $selectedTahunAjaranId = $activeTahunAjaran?->id;
        }

        // 3. Query dasar per unit sekolah
        $baseQuery = Kelas::query()->where('school_id', $selectedSchoolId);

        if ($selectedTahunAjaranId) {
            $baseQuery->where('tahun_ajaran_id', $selectedTahunAjaranId);
        }

        // 4. Hitung metrik statistik ringkasan (KPI Cards)
        $totalCount = (clone $baseQuery)->count();
        $activeCount = (clone $baseQuery)->where('is_active', true)->count();
        $inactiveCount = $totalCount - $activeCount;
        $totalKapasitas = (int) (clone $baseQuery)->where('is_active', true)->sum('kapasitas');
        $assignedWaliCount = (clone $baseQuery)->whereNotNull('wali_kelas_id')->count();

        // 5. Query data tabel dengan eager loading dan filter
        $query = (clone $baseQuery)->with(['tahunAjaran', 'tingkatan', 'jurusan', 'waliKelas'])->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%")
                    ->orWhere('ruangan', 'like', "%{$search}%")
                    ->orWhereHas('waliKelas', function ($wq) use ($search) {
                        $wq->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('tingkatan_id')) {
            $tingkatanFilter = $request->query('tingkatan_id');
            if (is_numeric($tingkatanFilter)) {
                $query->where('tingkatan_id', (int) $tingkatanFilter);
            }
        }

        if ($request->filled('jurusan_id')) {
            $jurusanFilter = $request->query('jurusan_id');
            if ($jurusanFilter === 'umum') {
                $query->whereNull('jurusan_id');
            } elseif (is_numeric($jurusanFilter)) {
                $query->where('jurusan_id', (int) $jurusanFilter);
            }
        }

        if ($request->filled('status')) {
            $status = $request->query('status');
            if ($status === 'aktif') {
                $query->where('is_active', true);
            } elseif ($status === 'nonaktif') {
                $query->where('is_active', false);
            }
        }

        // Paginasi dinamis (15, 30, 90, semua)
        $perPageInput = $request->query('per_page', '15');
        if ($perPageInput === 'semua' || $perPageInput === 'all') {
            $perPage = 1000;
        } elseif (in_array($perPageInput, ['15', '30', '90'], true)) {
            $perPage = (int) $perPageInput;
        } else {
            $perPage = 15;
            $perPageInput = '15';
        }

        $kelasList = $query->paginate($perPage)->withQueryString();

        // Data referensi untuk filter dan modal form
        $tingkatans = Tingkatan::query()
            ->where('school_id', $selectedSchoolId)
            ->aktif()
            ->ordered()
            ->get();

        $jurusans = Jurusan::query()
            ->where('school_id', $selectedSchoolId)
            ->aktif()
            ->orderBy('nama')
            ->get();

        $gtks = Gtk::query()
            ->where('school_id', $selectedSchoolId)
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'gelar_depan', 'gelar_belakang', 'nip']);

        // Peta penugasan wali kelas untuk soft indicator (GTK ID => Nama Kelas)
        $assignedWaliMap = Kelas::query()
            ->where('school_id', $selectedSchoolId)
            ->when($selectedTahunAjaranId, fn ($q) => $q->where('tahun_ajaran_id', $selectedTahunAjaranId))
            ->whereNotNull('wali_kelas_id')
            ->pluck('nama', 'wali_kelas_id')
            ->all();

        return view('rombel.kelas.index', compact(
            'schools',
            'selectedSchool',
            'selectedSchoolId',
            'tahunAjarans',
            'activeTahunAjaran',
            'selectedTahunAjaranId',
            'kelasList',
            'tingkatans',
            'jurusans',
            'gtks',
            'assignedWaliMap',
            'perPageInput',
            'totalCount',
            'activeCount',
            'inactiveCount',
            'totalKapasitas',
            'assignedWaliCount'
        ));
    }

    public function template(Request $request, SpreadsheetService $spreadsheet): StreamedResponse
    {
        [, $schoolId] = $this->resolveSchoolContext($request);
        $tingkatans = Tingkatan::query()->where('school_id', $schoolId)->aktif()->ordered()->get(['kode', 'nama']);
        $jurusans = Jurusan::query()->where('school_id', $schoolId)->aktif()->orderBy('kode')->get(['kode', 'nama']);
        $waliKelas = Gtk::query()->where('school_id', $schoolId)->where('is_active', true)
            ->whereNotNull('nip')->where('nip', '!=', '')->orderBy('nama_lengkap')->get(['nip', 'nama_lengkap']);

        return $spreadsheet->template('Template_Import_Data_Kelas_INFORA.xlsx', [
            'Kode Kelas*', 'Nama Kelas*', 'Kode Tingkatan*', 'Kode Jurusan', 'Ruangan', 'Kapasitas', 'NIP Wali Kelas',
        ], [
            ['X-1', 'Kelas X 1', $tingkatans->first()?->kode, '', 'Ruang 101', 36, ''],
        ], [
            'sheet_title' => 'Template Data Kelas',
            'text_columns' => [1, 3, 4, 7],
            'reference_sheet' => [
                'title' => 'Panduan & Referensi',
                'columns' => [
                    'Kode Tingkatan' => $tingkatans->pluck('kode')->all(),
                    'Nama Tingkatan' => $tingkatans->pluck('nama')->all(),
                    'Kode Jurusan' => $jurusans->pluck('kode')->all(),
                    'Nama Jurusan' => $jurusans->pluck('nama')->all(),
                    'NIP Wali Kelas' => $waliKelas->pluck('nip')->all(),
                    'Nama Wali Kelas' => $waliKelas->pluck('nama_lengkap')->all(),
                    'Panduan' => [
                        'Hapus baris contoh. Pilih tahun ajaran tujuan pada modal impor.',
                        'Kolom bertanda * wajib diisi. Referensi harus aktif dan berasal dari sekolah ini.',
                        'Kode kelas yang sama pada tahun ajaran tujuan memperbarui data dan memerlukan izin ubah.',
                        'Kolom opsional kosong mempertahankan nilai lama. Kapasitas data baru yang kosong menjadi 36.',
                        'Kapasitas diisi 1 sampai 100 murid. Data baru otomatis aktif; status dikelola melalui perubahan data.',
                    ],
                ],
            ],
        ]);
    }

    public function import(ImportKelasRequest $request, SpreadsheetService $spreadsheet): RedirectResponse
    {
        [, $schoolId] = $this->resolveSchoolContext($request);
        $this->authorizeSchool($request, $schoolId);
        $tahunAjaranId = (int) $request->validated('tahun_ajaran_id');
        $redirectParameters = ['tahun_ajaran_id' => $tahunAjaranId];

        try {
            $rows = $spreadsheet->readRows($request->file('file'));
        } catch (SpreadsheetException $exception) {
            return redirect()->route('rombel.kelas.index', $redirectParameters)->withInput($request->except('file'))
                ->withErrors(['file' => 'Berkas spreadsheet tidak dapat dibaca. Unggah ulang berkas Excel atau CSV yang valid.']);
        }
        if ($rows === []) {
            return redirect()->route('rombel.kelas.index', $redirectParameters)->withInput($request->except('file'))
                ->withErrors(['file' => 'Berkas spreadsheet kosong atau tidak berisi data kelas.']);
        }
        foreach ([['kode_kelas', 'kode'], ['nama_kelas', 'nama'], ['kode_tingkatan']] as $headers) {
            if (array_intersect($headers, array_keys($rows[0])) === []) {
                return redirect()->route('rombel.kelas.index', $redirectParameters)->withInput($request->except('file'))
                    ->withErrors(['file' => 'Kolom wajib adalah Kode Kelas, Nama Kelas, dan Kode Tingkatan. Gunakan template yang tersedia.']);
            }
        }

        $tingkatans = Tingkatan::query()->where('school_id', $schoolId)->aktif()->get(['id', 'kode'])->groupBy('kode');
        $jurusans = Jurusan::query()->where('school_id', $schoolId)->aktif()->get(['id', 'kode'])->groupBy('kode');
        $waliKelas = Gtk::query()->where('school_id', $schoolId)->where('is_active', true)->get(['id', 'nip'])->groupBy('nip');
        $canEdit = $request->user()->canAccessRoute('edit');

        [$inserted, $updated, $skipped, $errors] = DB::transaction(function () use ($rows, $request, $schoolId, $tahunAjaranId, $tingkatans, $jurusans, $waliKelas, $canEdit): array {
            $inserted = $updated = $skipped = 0;
            $errors = [];
            foreach ($rows as $index => $row) {
                $kode = TextFormatter::upper(trim((string) ($row['kode_kelas'] ?? $row['kode'] ?? '')));
                $matches = Kelas::query()->where('school_id', $schoolId)->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('kode', $kode)->limit(2)->get();
                $kelas = $matches->first();
                $kapasitas = trim((string) ($row['kapasitas'] ?? ''));
                $data = [
                    'school_id' => $schoolId, 'tahun_ajaran_id' => $tahunAjaranId, 'kode' => $kode,
                    'nama' => TextFormatter::titleCase(trim((string) ($row['nama_kelas'] ?? $row['nama'] ?? ''))),
                    'kapasitas' => $kapasitas !== '' ? $kapasitas : ($kelas?->kapasitas ?? 36),
                ];
                $ruangan = trim((string) ($row['ruangan'] ?? ''));
                if ($ruangan !== '') {
                    $data['ruangan'] = TextFormatter::titleCase($ruangan);
                }

                $referenceErrors = [];
                foreach ([
                    'tingkatan_id' => [$tingkatans, TextFormatter::upper(trim((string) ($row['kode_tingkatan'] ?? ''))), 'Kode tingkatan'],
                    'jurusan_id' => [$jurusans, TextFormatter::upper(trim((string) ($row['kode_jurusan'] ?? ''))), 'Kode jurusan'],
                    'wali_kelas_id' => [$waliKelas, trim((string) ($row['nip_wali_kelas'] ?? '')), 'NIP wali kelas'],
                ] as $field => [$references, $referenceCode, $label]) {
                    if ($referenceCode !== '') {
                        $referenceMatches = $references->get($referenceCode, collect());
                        if ($referenceMatches->count() === 1) {
                            $data[$field] = $referenceMatches->first()->id;
                        } else {
                            $referenceErrors[$field] = $label.' tidak ditemukan atau tidak unik pada data aktif sekolah ini.';
                        }
                    }
                }

                $validator = Validator::make($data, $request->rowRules($kelas), $request->messages(), $request->attributes());
                $validator->after(function (RowValidator $validator) use ($referenceErrors): void {
                    foreach ($referenceErrors as $field => $message) {
                        $validator->errors()->forget($field);
                        $validator->errors()->add($field, $message);
                    }
                });
                $error = null;
                if ($validator->fails()) {
                    $error = $validator->errors()->first();
                } elseif ($matches->count() > 1) {
                    $error = 'Kode kelas cocok dengan lebih dari satu data pada tahun ajaran ini. Periksa data kelas sebelum mengimpor.';
                } elseif ($kelas && ! $canEdit) {
                    $error = 'Anda tidak memiliki izin ubah untuk memperbarui kelas yang sudah ada.';
                } elseif ($kelas) {
                    $kelas->update($validator->validated());
                    $updated++;
                } else {
                    Kelas::create([...$validator->validated(), 'is_active' => true]);
                    $inserted++;
                }
                if ($error !== null) {
                    $skipped++;
                    if (count($errors) < 10) {
                        $errors[] = 'Data ke-'.($index + 1).' ('.($kode ?: 'tanpa kode').'): '.$error;
                    }
                }
            }

            return [$inserted, $updated, $skipped, $errors];
        });

        return redirect()->route('rombel.kelas.index', $redirectParameters)
            ->with($inserted + $updated > 0 ? 'success' : 'error', "Impor kelas selesai: {$inserted} data baru, {$updated} data diperbarui, {$skipped} data dilewati.")
            ->with('kelas_import_errors', $errors);
    }

    /**
     * Simpan data kelas baru ke dalam basis data.
     */
    public function store(StoreKelasRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->user()?->school_id) {
            $data['school_id'] = $request->user()->school_id;
        }

        $kelas = Kelas::create($data);

        return redirect()
            ->route('rombel.kelas.index', $this->schoolRedirectParams($request, $kelas->school_id, [
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            ]))
            ->with('success', "Data kelas {$kelas->nama} berhasil ditambahkan ke dalam sistem.");
    }

    /**
     * Perbarui data kelas di dalam basis data.
     */
    public function update(UpdateKelasRequest $request, Kelas $kelas): RedirectResponse
    {
        $this->authorizeSchool($request, $kelas->school_id);

        $data = $request->validated();
        if ($request->user()?->school_id) {
            $data['school_id'] = $request->user()->school_id;
        }

        $kelas->update($data);

        return redirect()
            ->route('rombel.kelas.index', $this->schoolRedirectParams($request, $kelas->school_id, [
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            ]))
            ->with('success', "Data kelas {$kelas->nama} berhasil diperbarui.");
    }

    /**
     * Hapus data kelas dari basis data.
     */
    public function destroy(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->authorizeSchool($request, $kelas->school_id);

        if (PenugasanMengajar::query()->where('kelas_id', $kelas->id)->exists()) {
            return redirect()->route('rombel.kelas.index', ['tahun_ajaran_id' => $kelas->tahun_ajaran_id])
                ->with('error', 'Kelas masih dirujuk oleh penugasan mengajar. Nonaktifkan kelas untuk mempertahankan riwayatnya.');
        }

        $schoolId = $kelas->school_id;
        $tahunAjaranId = $kelas->tahun_ajaran_id;
        $nama = $kelas->nama;

        $kelas->delete();

        return redirect()
            ->route('rombel.kelas.index', $this->schoolRedirectParams($request, $schoolId, [
                'tahun_ajaran_id' => $tahunAjaranId,
            ]))
            ->with('success', "Data kelas {$nama} berhasil dihapus dari sistem.");
    }

    /**
     * Ubah status aktif/non-aktif kelas secara cepat.
     */
    public function toggleStatus(Request $request, Kelas $kelas): RedirectResponse
    {
        $this->authorizeSchool($request, $kelas->school_id);

        $kelas->update([
            'is_active' => ! $kelas->is_active,
        ]);

        $statusText = $kelas->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('rombel.kelas.index', $this->schoolRedirectParams($request, $kelas->school_id, [
                'tahun_ajaran_id' => $kelas->tahun_ajaran_id,
            ]))
            ->with('success', "Status kelas {$kelas->nama} berhasil {$statusText}.");
    }
}
