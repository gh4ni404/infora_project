<?php

namespace App\Http\Controllers\Rombel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rombel\DestroyPenugasanMengajarRequest;
use App\Http\Requests\Rombel\ImportPenugasanMengajarRequest;
use App\Http\Requests\Rombel\StorePenugasanMengajarRequest;
use App\Http\Requests\Rombel\UpdatePenugasanMengajarRequest;
use App\Models\Gtk;
use App\Models\JadwalPelajaran;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PenugasanMengajar;
use App\Models\Semester;
use App\Models\SesiAbsensiMurid;
use App\Models\TahunAjaran;
use App\Services\SpreadsheetService;
use App\Support\TextFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenugasanMengajarController extends Controller
{
    public function index(Request $request): View
    {
        [$selectedSchool, $selectedSchoolId] = $this->resolveSchoolContext($request);

        $tahunAjarans = TahunAjaran::query()->where('school_id', $selectedSchoolId)->orderByDesc('tahun')->get();
        $defaultTahunAjaran = $tahunAjarans->firstWhere('is_active', true) ?? $tahunAjarans->first();
        $selectedTahunAjaranId = (int) $request->query('tahun_ajaran_id', $defaultTahunAjaran?->id);
        $semesters = Semester::query()->with('tahunAjaran')
            ->whereHas('tahunAjaran', fn (Builder $query) => $query->where('school_id', $selectedSchoolId))
            ->orderBy('semester')->get();
        $periodSemesters = $semesters->where('tahun_ajaran_id', $selectedTahunAjaranId);
        $defaultSemester = $periodSemesters->firstWhere('is_active', true) ?? $periodSemesters->first();
        $selectedSemesterId = (int) $request->query('semester_id', $defaultSemester?->id);

        $query = PenugasanMengajar::query()->untukSekolah($selectedSchoolId);
        if ($selectedTahunAjaranId) {
            $query->where('tahun_ajaran_id', $selectedTahunAjaranId);
        }
        if ($selectedSemesterId) {
            $query->where('semester_id', $selectedSemesterId);
        }
        foreach (['gtk_id', 'kelas_id', 'mapel_id'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, (int) $request->query($field));
            }
        }
        if ($request->query('status') === 'aktif') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'nonaktif') {
            $query->where('is_active', false);
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('gtk', fn (Builder $guru) => $guru->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"))
                    ->orWhereHas('mapel', fn (Builder $mapel) => $mapel->where('nama', 'like', "%{$search}%")->orWhere('kode', 'like', "%{$search}%"))
                    ->orWhereHas('kelas', fn (Builder $kelas) => $kelas->where('nama', 'like', "%{$search}%"));
            });
        }

        $totalCount = (clone $query)->count();
        $activeCount = (clone $query)->where('is_active', true)->count();
        $guruCount = (clone $query)->distinct()->count('gtk_id');
        $kelasCount = (clone $query)->distinct()->count('kelas_id');
        $perPageInput = $request->query('per_page', '15');
        if (! in_array($perPageInput, ['15', '30', '90', 'semua', 'all'], true)) {
            $perPageInput = '15';
        }
        $perPage = in_array($perPageInput, ['semua', 'all'], true) ? 1000 : (int) $perPageInput;
        $penugasans = $query->with(['gtk', 'mapel', 'kelas', 'tahunAjaran', 'semester'])
            ->orderByDesc('tanggal_mulai')->orderByDesc('id')->paginate($perPage)->withQueryString();

        $gtks = Gtk::query()->where('school_id', $selectedSchoolId)->pendidik()->orderBy('nama_lengkap')->get();
        $kelasList = Kelas::query()->where('school_id', $selectedSchoolId)->orderBy('nama')->get();
        $mapels = Mapel::query()->where('school_id', $selectedSchoolId)->orderBy('nama')->get();

        return view('rombel.penugasan-mengajar.index', compact(
            'selectedSchool', 'selectedSchoolId', 'tahunAjarans', 'semesters',
            'selectedTahunAjaranId', 'selectedSemesterId', 'periodSemesters', 'penugasans',
            'gtks', 'kelasList', 'mapels', 'totalCount', 'activeCount', 'guruCount', 'kelasCount', 'perPageInput'
        ));
    }

    public function template(Request $request, SpreadsheetService $spreadsheet): StreamedResponse
    {
        [, $schoolId] = $this->resolveSchoolContext($request);
        $gtks = Gtk::query()->where('school_id', $schoolId)->pendidik()->where('is_active', true)
            ->orderBy('nama_lengkap')->get(['nik', 'nama_lengkap']);
        $kelasList = Kelas::query()->with('tahunAjaran')->where('school_id', $schoolId)
            ->where('is_active', true)->orderBy('kode')->get();
        $mapels = Mapel::query()->where('school_id', $schoolId)->aktif()->orderBy('kode')->get(['kode', 'nama', 'beban_jam']);
        $identitasGuru = $gtks->pluck('nik')
            ->filter(fn (?string $value): bool => filled($value))->unique()->values();

        return $spreadsheet->template('Template_Import_Penugasan_Mengajar_INFORA.xlsx', [
            'Identitas Guru*', 'Kode Kelas*', 'Kode Mapel*', 'JP per Minggu', 'Tanggal Mulai', 'Tanggal Selesai',
        ], [
            [$identitasGuru->first(), $kelasList->first()?->kode, $mapels->first()?->kode, '', '', ''],
        ], [
            'sheet_title' => 'Penugasan Mengajar',
            'text_columns' => [1, 2, 3, 5, 6],
            'validations' => [
                'Identitas Guru*' => [
                    'options' => $identitasGuru->all(),
                    'title' => 'Pilih NIK Guru',
                    'prompt' => 'Pilih NIK guru dari daftar.',
                ],
                'Kode Kelas*' => [
                    'options' => $kelasList->pluck('kode')->filter(fn (?string $kode): bool => filled($kode))->all(),
                    'title' => 'Pilih Kode Kelas',
                    'prompt' => 'Pilih kode kelas sesuai tahun ajaran tujuan impor.',
                ],
                'Kode Mapel*' => [
                    'options' => $mapels->pluck('kode')->all(),
                    'title' => 'Pilih Kode Mapel',
                    'prompt' => 'Pilih kode mata pelajaran dari daftar.',
                ],
            ],
            'reference_sheet' => [
                'title' => 'Panduan & Referensi',
                'columns' => [
                    'NIK Guru' => $gtks->pluck('nik')->all(),
                    'Nama Guru' => $gtks->pluck('nama_lengkap')->all(),
                    'Kode Kelas' => $kelasList->pluck('kode')->all(),
                    'Nama Kelas' => $kelasList->pluck('nama')->all(),
                    'Tahun Ajaran Kelas' => $kelasList->map(fn (Kelas $kelas): string => $kelas->tahunAjaran->tahun)->all(),
                    'Kode Mapel' => $mapels->pluck('kode')->all(),
                    'Nama Mapel' => $mapels->pluck('nama')->all(),
                    'Beban Jam Mapel' => $mapels->pluck('beban_jam')->all(),
                    'Panduan' => [
                        'Pilih tahun ajaran dan semester tujuan di modal impor. Hapus baris contoh.',
                        'Gunakan dropdown pada Identitas Guru, Kode Kelas, dan Kode Mapel untuk memilih referensi yang tersedia.',
                        'Identitas Guru diisi NIK guru. Simpan NIK sebagai teks agar digit tetap utuh.',
                        'Kolom bertanda * wajib. Guru, kelas, dan mapel harus aktif dan berasal dari sekolah ini.',
                        'Kode kelas harus berada pada tahun ajaran tujuan. Identitas dan kode yang ambigu ditolak.',
                        'JP kosong mengambil beban jam mapel untuk data baru, atau mempertahankan JP penugasan lama.',
                        'Tanggal opsional memakai format YYYY-MM-DD. Tanggal kosong mengikuti rentang semester tujuan.',
                        'Guru, kelas, mapel, semester, dan kedua tanggal yang sama memperbarui data dengan izin ubah.',
                        'Data baru otomatis aktif. Status dan keterangan tidak diimpor; penugasan aktif yang tumpang tindih ditolak.',
                    ],
                ],
            ],
        ]);
    }

    public function import(ImportPenugasanMengajarRequest $request, SpreadsheetService $spreadsheet): RedirectResponse
    {
        [, $schoolId] = $this->resolveSchoolContext($request);
        $this->authorizeSchool($request, $schoolId);
        $tahunAjaranId = (int) $request->validated('tahun_ajaran_id');
        $semester = Semester::query()->findOrFail($request->validated('semester_id'));
        $redirectParameters = ['tahun_ajaran_id' => $tahunAjaranId, 'semester_id' => $semester->id];

        try {
            $rows = $spreadsheet->readRows($request->file('file'));
        } catch (SpreadsheetException $exception) {
            return redirect()->route('rombel.penugasan-mengajar.index', $redirectParameters)->withInput($request->except('file'))
                ->withErrors(['file' => 'Berkas spreadsheet tidak dapat dibaca. Unggah ulang berkas Excel atau CSV yang valid.']);
        }
        if ($rows === []) {
            return redirect()->route('rombel.penugasan-mengajar.index', $redirectParameters)->withInput($request->except('file'))
                ->withErrors(['file' => 'Berkas spreadsheet kosong atau tidak berisi data penugasan mengajar.']);
        }
        if (array_diff(['identitas_guru', 'kode_kelas', 'kode_mapel'], array_keys($rows[0])) !== []) {
            return redirect()->route('rombel.penugasan-mengajar.index', $redirectParameters)->withInput($request->except('file'))
                ->withErrors(['file' => 'Kolom wajib adalah Identitas Guru, Kode Kelas, dan Kode Mapel. Gunakan template yang tersedia.']);
        }

        $kelasList = Kelas::query()->where('school_id', $schoolId)->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('is_active', true)->get()->groupBy('kode');
        $mapels = Mapel::query()->where('school_id', $schoolId)->aktif()->get()->groupBy('kode');
        $canEdit = $request->user()->canAccessRoute('edit');
        $inserted = $updated = $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $identitas = trim((string) ($row['identitas_guru'] ?? ''));
            $kodeKelas = TextFormatter::upper(trim((string) ($row['kode_kelas'] ?? '')));
            $kodeMapel = TextFormatter::upper(trim((string) ($row['kode_mapel'] ?? '')));

            try {
                $guruMatches = Gtk::query()->where('school_id', $schoolId)->pendidik()->where('is_active', true)
                    ->where('nik', $identitas)->limit(2)->get();
                $kelasMatches = $kelasList->get($kodeKelas, collect());
                $mapelMatches = $mapels->get($kodeMapel, collect());
                foreach ([
                    'gtk_id' => [$guruMatches, $identitas, 'NIK guru'],
                    'kelas_id' => [$kelasMatches, $kodeKelas, 'Kode kelas pada tahun ajaran tujuan'],
                    'mapel_id' => [$mapelMatches, $kodeMapel, 'Kode mata pelajaran'],
                ] as $field => [$matches, $referenceCode, $label]) {
                    if ($referenceCode === '' || $matches->count() !== 1) {
                        throw ValidationException::withMessages([$field => $label.' tidak ditemukan atau tidak unik pada data aktif sekolah ini.']);
                    }
                }
                $mapel = $mapelMatches->first();
                $data = [
                    'school_id' => $schoolId, 'tahun_ajaran_id' => $tahunAjaranId, 'semester_id' => $semester->id,
                    'gtk_id' => $guruMatches->first()->id, 'kelas_id' => $kelasMatches->first()->id, 'mapel_id' => $mapel->id,
                ];
                foreach (['tanggal_mulai', 'tanggal_selesai'] as $field) {
                    $value = trim((string) ($row[$field] ?? ''));
                    if ($value !== '' && is_numeric($value)) {
                        $days = floor((float) $value);
                        if ($days < SpreadsheetDate::PHPToExcel($semester->tanggal_mulai) || $days > SpreadsheetDate::PHPToExcel($semester->tanggal_selesai)) {
                            throw ValidationException::withMessages([$field => 'Masa berlaku penugasan harus berada dalam rentang tanggal semester yang dipilih.']);
                        }
                        $value = SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
                    }
                    $data[$field] = $value === '' ? $semester->{$field}->toDateString() : $value;
                }
                $matches = PenugasanMengajar::query()->untukSekolah($schoolId)->where('tahun_ajaran_id', $tahunAjaranId)
                    ->where('semester_id', $semester->id)->where('kelas_id', $data['kelas_id'])
                    ->where('gtk_id', $data['gtk_id'])->where('mapel_id', $data['mapel_id'])->get()
                    ->filter(fn (PenugasanMengajar $penugasan): bool => $penugasan->tanggal_mulai->toDateString() === $data['tanggal_mulai']
                        && $penugasan->tanggal_selesai->toDateString() === $data['tanggal_selesai']);
                if ($matches->count() > 1) {
                    throw ValidationException::withMessages(['file' => 'Lebih dari satu penugasan memiliki guru, kelas, mapel, semester, dan tanggal yang sama. Periksa data sebelum mengimpor.']);
                }
                $penugasan = $matches->first();
                if ($penugasan && ! $canEdit) {
                    throw ValidationException::withMessages(['file' => 'Anda tidak memiliki izin ubah untuk memperbarui penugasan yang sudah ada.']);
                }
                $jp = trim((string) ($row['jp_per_minggu'] ?? ''));
                $data['jp_per_minggu'] = $jp !== '' ? $jp : ($penugasan?->jp_per_minggu ?? $mapel->beban_jam);
                $data['is_active'] = $penugasan?->is_active ?? true;
                $data = $request->rowValidator($data)->validate();
                $this->savePenugasan($data, $penugasan, $penugasan?->lock_version);
                if ($penugasan) {
                    $updated++;
                } else {
                    $inserted++;
                }
            } catch (ValidationException $exception) {
                $skipped++;
                if (count($errors) < 10) {
                    $errors[] = 'Data ke-'.($index + 1).' ('.$kodeKelas.' / '.$kodeMapel.'): '.$exception->validator->errors()->first();
                }
            }
        }

        return redirect()->route('rombel.penugasan-mengajar.index', $redirectParameters)
            ->with($inserted + $updated > 0 ? 'success' : 'error', "Impor penugasan mengajar selesai: {$inserted} data baru, {$updated} data diperbarui, {$skipped} data dilewati.")
            ->with('penugasan_import_errors', $errors);
    }

    public function store(StorePenugasanMengajarRequest $request): RedirectResponse
    {
        $penugasan = $this->savePenugasan($request->validated());

        return redirect()->route('rombel.penugasan-mengajar.index', [
            'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id,
        ])->with('success', 'Penugasan mengajar berhasil ditambahkan.');
    }

    public function edit(Request $request, PenugasanMengajar $penugasan): RedirectResponse
    {
        $this->authorizeSchool($request, $penugasan->school_id);
        [, $schoolId] = $this->resolveSchoolContext($request);
        abort_unless($penugasan->school_id === $schoolId, 403);

        return redirect()->route('rombel.penugasan-mengajar.index', [
            'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id,
        ]);
    }

    public function update(UpdatePenugasanMengajarRequest $request, PenugasanMengajar $penugasan): RedirectResponse
    {
        $this->authorizeSchool($request, $penugasan->school_id);
        $data = $request->validated();
        $expectedVersion = (int) $data['lock_version'];
        unset($data['lock_version']);
        $penugasan = $this->savePenugasan($data, $penugasan, $expectedVersion);

        return redirect()->route('rombel.penugasan-mengajar.index', [
            'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id,
        ])->with('success', 'Penugasan mengajar berhasil diperbarui.');
    }

    public function destroy(DestroyPenugasanMengajarRequest $request, PenugasanMengajar $penugasan): RedirectResponse
    {
        $this->authorizeSchool($request, $penugasan->school_id);
        Cache::lock('penugasan-mengajar:sekolah:'.$penugasan->school_id, 30)->block(5, function () use ($request, $penugasan): void {
            $penugasan->refresh();
            if ($penugasan->lock_version !== (int) $request->validated('lock_version')) {
                throw ValidationException::withMessages(['lock_version' => 'Penugasan sudah diperbarui. Muat ulang halaman sebelum menghapus.']);
            }
            if (JadwalPelajaran::query()->where('penugasan_mengajar_id', $penugasan->id)->exists()
                || SesiAbsensiMurid::query()->where('penugasan_mengajar_id', $penugasan->id)->exists()) {
                throw ValidationException::withMessages(['jadwal' => 'Penugasan sudah dipakai jadwal atau pertemuan. Nonaktifkan penugasan untuk mempertahankan riwayat.']);
            }
            $penugasan->delete();
        });

        return redirect()->route('rombel.penugasan-mengajar.index', [
            'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id,
        ])->with('success', 'Penugasan mengajar berhasil dihapus.');
    }

    /**
     * @param  array{school_id: int|string, tahun_ajaran_id: int|string, semester_id: int|string, kelas_id: int|string, gtk_id: int|string, mapel_id: int|string, jp_per_minggu: int|string, tanggal_mulai: string, tanggal_selesai: string, is_active: bool|int|string, keterangan?: ?string}  $data
     */
    protected function savePenugasan(array $data, ?PenugasanMengajar $penugasan = null, ?int $expectedVersion = null): PenugasanMengajar
    {
        return Cache::lock('penugasan-mengajar:sekolah:'.$data['school_id'], 30)->block(5, function () use ($data, $penugasan, $expectedVersion): PenugasanMengajar {
            return DB::transaction(function () use ($data, $penugasan, $expectedVersion): PenugasanMengajar {
                if ($penugasan !== null) {
                    $penugasan->refresh();
                    if ($penugasan->lock_version !== $expectedVersion) {
                        throw ValidationException::withMessages(['lock_version' => 'Penugasan sudah diperbarui oleh pengguna lain. Muat ulang halaman sebelum menyimpan.']);
                    }
                    if (JadwalPelajaran::query()->where('penugasan_mengajar_id', $penugasan->id)->exists()) {
                        foreach (['school_id', 'tahun_ajaran_id', 'semester_id', 'kelas_id', 'gtk_id', 'mapel_id', 'jp_per_minggu', 'tanggal_mulai', 'tanggal_selesai'] as $field) {
                            if ((string) $penugasan->getRawOriginal($field) !== (string) $data[$field]) {
                                throw ValidationException::withMessages([$field => 'Penugasan sudah dipakai jadwal. Ubah jadwal terlebih dahulu atau gunakan penugasan baru; status dan keterangan tetap dapat diubah.']);
                            }
                        }
                    }
                }

                if ($data['is_active']) {
                    $duplicate = PenugasanMengajar::query()->untukSekolah((int) $data['school_id'])
                        ->where('semester_id', $data['semester_id'])->where('kelas_id', $data['kelas_id'])
                        ->where('gtk_id', $data['gtk_id'])->where('mapel_id', $data['mapel_id'])
                        ->where('is_active', true)->where('tanggal_mulai', '<=', $data['tanggal_selesai'])
                        ->where('tanggal_selesai', '>=', $data['tanggal_mulai']);
                    if ($penugasan !== null) {
                        $duplicate->whereKeyNot($penugasan->id);
                    }
                    if ($duplicate->exists()) {
                        throw ValidationException::withMessages(['gtk_id' => 'Guru sudah memiliki penugasan aktif untuk mapel dan kelas ini pada masa berlaku yang bertumpang tindih.']);
                    }
                }

                $penugasan ??= new PenugasanMengajar;
                $penugasan->fill($data);
                $penugasan->lock_version = $penugasan->exists ? $penugasan->lock_version + 1 : 1;
                $penugasan->save();

                return $penugasan;
            });
        });
    }
}
