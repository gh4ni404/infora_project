<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\ImportMapelRequest;
use App\Http\Requests\Master\StoreMapelRequest;
use App\Http\Requests\Master\UpdateMapelRequest;
use App\Models\Jurusan;
use App\Models\Mapel;
use App\Models\PenugasanMengajar;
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

class MapelController extends Controller
{
    /**
     * Tampilkan daftar master data mata pelajaran beserta kartu metrik dan filter.
     */
    public function index(Request $request): View
    {
        // 1 & 2. Tentukan sekolah terpilih (konsisten dengan arsitektur multi-tenancy)
        [$selectedSchool, $selectedSchoolId, $schools] = $this->resolveSchoolContext($request);

        // 3. Query dasar per unit sekolah
        $baseQuery = Mapel::query()->where('school_id', $selectedSchoolId);

        // 4. Hitung metrik statistik ringkasan (KPI)
        $totalCount = (clone $baseQuery)->count();
        $activeCount = (clone $baseQuery)->where('is_active', true)->count();
        $inactiveCount = $totalCount - $activeCount;
        $totalBebanJam = (int) (clone $baseQuery)->where('is_active', true)->sum('beban_jam');

        // 5. Query data tabel dengan filter pencarian, status, kelompok, dan jurusan
        $query = (clone $baseQuery)->with(['jurusan'])->latest();

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%")
                    ->orWhere('singkatan', 'like', "%{$search}%")
                    ->orWhere('keterangan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $status = $request->query('status');
            if ($status === 'aktif') {
                $query->where('is_active', true);
            } elseif ($status === 'nonaktif') {
                $query->where('is_active', false);
            }
        }

        if ($request->filled('kelompok')) {
            $kelompok = $request->query('kelompok');
            if (in_array($kelompok, ['Umum', 'Kejuruan / Peminatan', 'Muatan Lokal', 'Pilihan'], true)) {
                $query->where('kelompok', $kelompok);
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

        // Paginasi (15, 30, 90, semua)
        $perPageInput = $request->query('per_page', '15');
        if ($perPageInput === 'semua' || $perPageInput === 'all') {
            $perPage = 1000;
        } elseif (in_array($perPageInput, ['15', '30', '90'], true)) {
            $perPage = (int) $perPageInput;
        } else {
            $perPage = 15;
            $perPageInput = '15';
        }

        $mapels = $query->paginate($perPage)->withQueryString();

        // Daftar jurusan aktif untuk unit sekolah yang dipilih
        $jurusans = Jurusan::query()
            ->where('school_id', $selectedSchoolId)
            ->aktif()
            ->orderBy('nama')
            ->get();

        return view('master.data-mapel.index', compact(
            'schools',
            'selectedSchool',
            'selectedSchoolId',
            'mapels',
            'jurusans',
            'perPageInput',
            'totalCount',
            'activeCount',
            'inactiveCount',
            'totalBebanJam'
        ));
    }

    public function template(Request $request, SpreadsheetService $spreadsheet): StreamedResponse
    {
        [, $schoolId] = $this->resolveSchoolContext($request);
        $jurusans = Jurusan::query()->where('school_id', $schoolId)->orderBy('kode')->get(['kode', 'nama']);
        $kelompok = ['Umum', 'Kejuruan / Peminatan', 'Muatan Lokal', 'Pilihan'];

        return $spreadsheet->template('Template_Import_Mata_Pelajaran_INFORA.xlsx', [
            'Kode*', 'Nama Mata Pelajaran*', 'Kelompok*', 'Beban Jam (JP)*', 'Kode Jurusan',
        ], [
            ['MTK', 'Matematika', 'Umum', 4, ''],
            ['BIND', 'Bahasa Indonesia', 'Umum', 4, ''],
        ], [
            'sheet_title' => 'Template Mata Pelajaran',
            'text_columns' => [1, 5],
            'validations' => ['Kelompok*' => $kelompok],
            'reference_sheet' => [
                'title' => 'Panduan & Referensi',
                'columns' => [
                    'Kelompok Mata Pelajaran' => $kelompok,
                    'Kode Jurusan' => $jurusans->pluck('kode')->all(),
                    'Nama Jurusan' => $jurusans->pluck('nama')->all(),
                    'Panduan' => [
                        'Hapus baris contoh sebelum mengisi data sekolah.',
                        'Kolom bertanda * wajib diisi. Beban jam harus 1 sampai 20 JP.',
                        'Kode yang sama di sekolah ini memperbarui data dan memerlukan izin ubah.',
                        'Kode Jurusan kosong mempertahankan jurusan lama saat memperbarui data.',
                        'Data baru otomatis aktif. Status diubah melalui perubahan data mata pelajaran.',
                    ],
                ],
            ],
        ]);
    }

    public function import(ImportMapelRequest $request, SpreadsheetService $spreadsheet): RedirectResponse
    {
        [, $schoolId] = $this->resolveSchoolContext($request);
        $this->authorizeSchool($request, $schoolId);

        try {
            $rows = $spreadsheet->readRows($request->file('file'));
        } catch (SpreadsheetException $exception) {
            return redirect()->route('master.data-mapel.index')->withInput($request->except('file'))
                ->withErrors(['file' => 'Berkas spreadsheet tidak dapat dibaca. Unggah ulang berkas Excel atau CSV yang valid.']);
        }

        if ($rows === []) {
            return redirect()->route('master.data-mapel.index')->withInput($request->except('file'))
                ->withErrors(['file' => 'Berkas spreadsheet kosong atau tidak berisi data mata pelajaran.']);
        }
        foreach ([['kode'], ['nama_mata_pelajaran', 'nama'], ['kelompok'], ['beban_jam']] as $headers) {
            if (array_intersect($headers, array_keys($rows[0])) === []) {
                return redirect()->route('master.data-mapel.index')->withInput($request->except('file'))
                    ->withErrors(['file' => 'Kolom wajib adalah Kode, Nama Mata Pelajaran, Kelompok, dan Beban Jam (JP). Gunakan template yang tersedia.']);
            }
        }

        $jurusans = Jurusan::query()->where('school_id', $schoolId)->get(['id', 'kode'])->groupBy('kode');
        $canEdit = $request->user()->canAccessRoute('edit');
        $rules = $request->rowRules();

        [$inserted, $updated, $skipped, $errors] = DB::transaction(function () use ($rows, $request, $schoolId, $jurusans, $canEdit, $rules): array {
            $inserted = $updated = $skipped = 0;
            $errors = [];
            foreach ($rows as $index => $row) {
                $data = [
                    'school_id' => $schoolId,
                    'kode' => TextFormatter::upper(trim((string) ($row['kode'] ?? ''))),
                    'nama' => trim((string) ($row['nama_mata_pelajaran'] ?? $row['nama'] ?? '')),
                    'kelompok' => TextFormatter::titleCase(trim((string) ($row['kelompok'] ?? ''))),
                    'beban_jam' => $row['beban_jam'] ?? null,
                ];
                $jurusanCode = TextFormatter::upper(trim((string) ($row['kode_jurusan'] ?? '')));
                $matchingJurusans = $jurusans->get($jurusanCode, collect());
                if ($jurusanCode !== '' && $matchingJurusans->count() === 1) {
                    $data['jurusan_id'] = $matchingJurusans->first()->id;
                }

                $validator = Validator::make($data, $rules, $request->messages(), $request->attributes());
                if ($jurusanCode !== '' && $matchingJurusans->count() !== 1) {
                    $validator->after(function (RowValidator $validator): void {
                        $validator->errors()->add('jurusan_id', 'Kode jurusan tidak ditemukan atau tidak unik di sekolah ini.');
                    });
                }
                $error = null;
                if ($validator->fails()) {
                    $error = $validator->errors()->first();
                } else {
                    $matches = Mapel::query()->where('school_id', $schoolId)->where('kode', $data['kode'])->limit(2)->get();
                    if ($matches->count() > 1) {
                        $error = 'Kode mapel cocok dengan lebih dari satu data. Periksa data mapel sebelum mengimpor.';
                    } elseif ($matches->isNotEmpty() && ! $canEdit) {
                        $error = 'Anda tidak memiliki izin ubah untuk memperbarui mata pelajaran yang sudah ada.';
                    } elseif ($matches->isNotEmpty()) {
                        $matches->first()->update($validator->validated());
                        $updated++;
                    } else {
                        Mapel::create([...$validator->validated(), 'is_active' => true]);
                        $inserted++;
                    }
                }
                if ($error !== null) {
                    $skipped++;
                    if (count($errors) < 10) {
                        $errors[] = 'Data ke-'.($index + 1).' ('.($data['kode'] ?: 'tanpa kode').'): '.$error;
                    }
                }
            }

            return [$inserted, $updated, $skipped, $errors];
        });

        return redirect()->route('master.data-mapel.index')
            ->with($inserted + $updated > 0 ? 'success' : 'error', "Impor mata pelajaran selesai: {$inserted} data baru, {$updated} data diperbarui, {$skipped} data dilewati.")
            ->with('mapel_import_errors', $errors);
    }

    /**
     * Simpan data mata pelajaran baru ke dalam basis data.
     */
    public function store(StoreMapelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if ($request->user()?->school_id) {
            $data['school_id'] = $request->user()->school_id;
        }

        $mapel = Mapel::create($data);

        return redirect()
            ->route('master.data-mapel.index', $this->schoolRedirectParams($request, $mapel->school_id))
            ->with('success', "Mata Pelajaran {$mapel->kode} ({$mapel->nama}) berhasil ditambahkan ke dalam sistem.");
    }

    /**
     * Perbarui data mata pelajaran di dalam basis data.
     */
    public function update(UpdateMapelRequest $request, Mapel $mapel): RedirectResponse
    {
        $this->authorizeSchool($request, $mapel->school_id);

        $data = $request->validated();
        if ($request->user()?->school_id) {
            $data['school_id'] = $request->user()->school_id;
        }

        $mapel->update($data);

        return redirect()
            ->route('master.data-mapel.index', $this->schoolRedirectParams($request, $mapel->school_id))
            ->with('success', "Data mata pelajaran {$mapel->kode} ({$mapel->nama}) berhasil diperbarui.");
    }

    /**
     * Hapus data mata pelajaran dari basis data.
     */
    public function destroy(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->authorizeSchool($request, $mapel->school_id);

        if (PenugasanMengajar::query()->where('mapel_id', $mapel->id)->exists()) {
            return redirect()->route('master.data-mapel.index')
                ->with('error', 'Mata pelajaran masih dirujuk oleh penugasan mengajar. Nonaktifkan mata pelajaran untuk mempertahankan riwayatnya.');
        }

        $schoolId = $mapel->school_id;
        $label = "{$mapel->kode} ({$mapel->nama})";

        $mapel->delete();

        return redirect()
            ->route('master.data-mapel.index', $this->schoolRedirectParams($request, $schoolId))
            ->with('success', "Data mata pelajaran {$label} berhasil dihapus dari sistem.");
    }

    /**
     * Ubah status aktif/non-aktif mata pelajaran secara cepat.
     */
    public function toggleStatus(Request $request, Mapel $mapel): RedirectResponse
    {
        $this->authorizeSchool($request, $mapel->school_id);

        $mapel->update([
            'is_active' => ! $mapel->is_active,
        ]);

        $statusText = $mapel->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('master.data-mapel.index', $this->schoolRedirectParams($request, $mapel->school_id))
            ->with('success', "Status mata pelajaran {$mapel->kode} berhasil {$statusText}.");
    }
}
