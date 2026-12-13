<?php

namespace App\Http\Controllers\Pembelajaran;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pembelajaran\DestroyJadwalPelajaranRequest;
use App\Http\Requests\Pembelajaran\OpenSesiJadwalRequest;
use App\Http\Requests\Pembelajaran\StoreJadwalPelajaranRequest;
use App\Http\Requests\Pembelajaran\UpdateJadwalPelajaranRequest;
use App\Http\Requests\Pembelajaran\UpdateSesiPelajaranRequest;
use App\Models\Gtk;
use App\Models\JadwalPelajaran;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\PenugasanMengajar;
use App\Models\Semester;
use App\Models\SesiAbsensiMurid;
use App\Services\SesiPelajaranService;
use App\Support\TextFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JadwalPelajaranController extends Controller
{
    public function index(Request $request): View
    {
        [$selectedSchool, $schoolId] = $this->resolveSchoolContext($request);
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $tanggal = (string) $request->query('tanggal', today()->toDateString());
        $libur = KalenderAkademik::query()->where('school_id', $schoolId)->where('libur_kbm', true)
            ->whereDate('tanggal_mulai', '<=', $tanggal)->whereDate('tanggal_selesai', '>=', $tanggal)->first();
        $selectedSemesterId = (int) $request->query('semester_id', Semester::activeFor($schoolId)?->id ?? 0);
        $semesters = Semester::query()->with('tahunAjaran')->whereHas('tahunAjaran', fn (Builder $query) => $query->where('school_id', $schoolId))->orderByDesc('id')->get();
        $query = JadwalPelajaran::query()->where('school_id', $schoolId);
        if ($selectedSemesterId) {
            $query->whereHas('penugasan', fn (Builder $penugasan) => $penugasan->where('semester_id', $selectedSemesterId));
        }
        foreach (['gtk_id', 'kelas_id'] as $field) {
            if ($request->filled($field)) {
                $query->whereHas('penugasan', fn (Builder $penugasan) => $penugasan->where($field, (int) $request->query($field)));
            }
        }
        if ($request->filled('ruangan')) {
            $query->where('ruangan', TextFormatter::upper(trim((string) $request->query('ruangan'))));
        }
        if ($request->filled('hari')) {
            $query->where('hari', (int) $request->query('hari'));
        }
        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function (Builder $query) use ($search): void {
                $query->where('ruangan', 'like', "%{$search}%")->orWhereHas('penugasan', function (Builder $penugasan) use ($search): void {
                    $penugasan->whereHas('gtk', fn (Builder $guru) => $guru->where('nama_lengkap', 'like', "%{$search}%"))
                        ->orWhereHas('kelas', fn (Builder $kelas) => $kelas->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('mapel', fn (Builder $mapel) => $mapel->where('nama', 'like', "%{$search}%"));
                });
            });
        }
        $totalCount = (clone $query)->count();
        $activeCount = (clone $query)->where('is_active', true)->count();
        $perPageInput = (string) $request->query('per_page', '15');
        if (! in_array($perPageInput, ['15', '30', '90', 'semua', 'all'], true)) {
            $perPageInput = '15';
        }
        $perPage = in_array($perPageInput, ['semua', 'all'], true) ? 1000 : (int) $perPageInput;
        $jadwals = (clone $query)->with(['penugasan.gtk', 'penugasan.kelas', 'penugasan.mapel', 'penugasan.tahunAjaran', 'penugasan.semester'])
            ->orderBy('hari')->orderBy('jam_mulai')->orderBy('id')->paginate($perPage)->withQueryString();
        $penugasans = PenugasanMengajar::query()->with(['gtk', 'kelas', 'mapel', 'tahunAjaran', 'semester'])->where('school_id', $schoolId)->where('is_active', true)
            ->whereHas('gtk', fn (Builder $guru) => $guru->where('is_active', true))
            ->whereHas('kelas', fn (Builder $kelas) => $kelas->where('is_active', true))
            ->whereHas('mapel', fn (Builder $mapel) => $mapel->where('is_active', true))->orderBy('kelas_id')->orderBy('gtk_id')->get();
        $kelasList = Kelas::query()->where('school_id', $schoolId)->orderBy('nama')->get();
        $gtks = Gtk::query()->where('school_id', $schoolId)->pendidik()->where('is_active', true)->orderBy('nama_lengkap')->get();
        $ruangans = JadwalPelajaran::query()->where('school_id', $schoolId)->distinct()->orderBy('ruangan')->pluck('ruangan')
            ->merge($kelasList->pluck('ruangan')->filter()->map(fn (string $ruang): string => TextFormatter::upper(trim($ruang))))->unique()->sort()->values();

        $sesiQuery = SesiAbsensiMurid::query()->where('school_id', $schoolId)->whereDate('tanggal', $tanggal)->whereNotNull('jadwal_pelajaran_id');
        foreach (['kelas_id', 'gtk_id', 'ruangan'] as $field) {
            if ($request->filled($field)) {
                $sesiQuery->where($field, $field === 'ruangan' ? TextFormatter::upper(trim((string) $request->query($field))) : (int) $request->query($field));
            }
        }
        if ($selectedSemesterId) {
            $sesiQuery->where('semester_id', $selectedSemesterId);
        }
        $sesis = $sesiQuery->with(['jadwal.penugasan.gtk', 'jadwal.penugasan.kelas', 'jadwal.penugasan.mapel', 'asal'])->withCount('absensis')->orderBy('jam_mulai')->orderBy('id')->get();
        $jadwalHarian = (clone $query)->berlakuPada($tanggal)->where('hari', Carbon::parse($tanggal)->dayOfWeekIso)
            ->with(['penugasan.gtk', 'penugasan.kelas', 'penugasan.mapel'])->orderBy('jam_mulai')->get();
        $agenda = [];
        $used = [];
        foreach ($jadwalHarian as $jadwal) {
            $sesi = $sesis->first(fn (SesiAbsensiMurid $sesi): bool => $sesi->jadwal_pelajaran_id === $jadwal->id && $sesi->sesi_asal_id === null);
            $sesi ??= $sesis->first(fn (SesiAbsensiMurid $sesi): bool => $sesi->jadwal_pelajaran_id === $jadwal->id && $sesi->status !== 'dibatalkan'
                && $sesi->jam_mulai === $jadwal->jam_mulai && $sesi->jam_selesai === $jadwal->jam_selesai);
            $agenda[] = ['jadwal' => $jadwal, 'sesi' => $sesi];
            if ($sesi) {
                $used[] = $sesi->id;
            }
        }
        foreach ($sesis as $sesi) {
            if (! in_array($sesi->id, $used, true)) {
                $agenda[] = ['jadwal' => $sesi->jadwal, 'sesi' => $sesi];
            }
        }
        $hariList = JadwalPelajaran::HARI;
        $user = $request->user();

        return view('pembelajaran.jadwal-ajar.index', compact(
            'selectedSchool', 'schoolId', 'jadwals', 'penugasans', 'kelasList', 'gtks', 'ruangans',
            'semesters', 'selectedSemesterId', 'tanggal', 'agenda', 'hariList', 'totalCount', 'activeCount', 'perPageInput', 'user', 'libur'
        ));
    }

    public function store(StoreJadwalPelajaranRequest $request): RedirectResponse
    {
        $jadwal = $this->saveJadwal($request->validated());

        return redirect()->route('pembelajaran.jadwal-ajar.index', ['semester_id' => $jadwal->penugasan->semester_id])->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function edit(Request $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $this->authorizeSchool($request, $jadwal->school_id);

        return redirect()->route('pembelajaran.jadwal-ajar.index', ['semester_id' => $jadwal->penugasan->semester_id]);
    }

    public function update(UpdateJadwalPelajaranRequest $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $this->authorizeSchool($request, $jadwal->school_id);
        $data = $request->validated();
        $version = (int) $data['lock_version'];
        unset($data['lock_version']);
        $jadwal = $this->saveJadwal($data, $jadwal, $version);

        return redirect()->route('pembelajaran.jadwal-ajar.index', ['semester_id' => $jadwal->penugasan->semester_id])->with('success', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(DestroyJadwalPelajaranRequest $request, JadwalPelajaran $jadwal): RedirectResponse
    {
        $this->authorizeSchool($request, $jadwal->school_id);
        $data = $request->validated();
        Cache::lock('penugasan-mengajar:sekolah:'.$jadwal->school_id, 30)->block(5, function () use ($jadwal, $data): void {
            $jadwal->refresh();
            if ($jadwal->lock_version !== (int) $data['lock_version']) {
                throw ValidationException::withMessages(['lock_version' => 'Jadwal sudah diperbarui. Muat ulang halaman sebelum menghapus.']);
            }
            if ($jadwal->sesis()->exists()) {
                throw ValidationException::withMessages(['jadwal' => 'Jadwal sudah memiliki pertemuan. Nonaktifkan jadwal untuk mempertahankan riwayat.']);
            }
            $jadwal->delete();
        });

        return redirect()->route('pembelajaran.jadwal-ajar.index')->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }

    public function openSession(OpenSesiJadwalRequest $request, JadwalPelajaran $jadwal, SesiPelajaranService $service): RedirectResponse
    {
        $this->authorizeSchool($request, $jadwal->school_id);
        $sesi = $service->open($jadwal, $request->validated('tanggal'), $request->user());

        return $this->scannerRedirect($sesi);
    }

    public function openMeeting(OpenSesiJadwalRequest $request, SesiAbsensiMurid $sesi, SesiPelajaranService $service): RedirectResponse
    {
        $this->authorizeSchool($request, $sesi->school_id);
        abort_unless($sesi->jadwal_pelajaran_id !== null, 404);
        $sesi = $service->open($sesi->jadwal, $request->validated('tanggal'), $request->user(), $sesi);

        return $this->scannerRedirect($sesi);
    }

    public function changeSession(UpdateSesiPelajaranRequest $request, SesiAbsensiMurid $sesi, SesiPelajaranService $service): RedirectResponse
    {
        $this->authorizeSchool($request, $sesi->school_id);
        $result = $service->change($sesi, $request->validated(), $request->user());

        return redirect()->route('pembelajaran.jadwal-ajar.index', ['tanggal' => $result->tanggal->toDateString(), 'semester_id' => $result->semester_id])
            ->with('success', $result->sesi_asal_id ? 'Pertemuan pengganti berhasil direncanakan. Pertemuan asal dibatalkan dan riwayatnya tetap tersedia.' : 'Pertemuan berhasil dibatalkan.');
    }

    private function scannerRedirect(SesiAbsensiMurid $sesi): RedirectResponse
    {
        return redirect()->route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'sesi_id' => $sesi->id, 'tanggal' => $sesi->tanggal->toDateString()])
            ->with('success', 'Pertemuan dibuka. Gunakan sesi ini untuk presensi QR.');
    }

    /** @param array<string, mixed> $data */
    private function saveJadwal(array $data, ?JadwalPelajaran $jadwal = null, ?int $version = null): JadwalPelajaran
    {
        return Cache::lock('penugasan-mengajar:sekolah:'.$data['school_id'], 30)->block(5, function () use ($data, $jadwal, $version): JadwalPelajaran {
            return DB::transaction(function () use ($data, $jadwal, $version): JadwalPelajaran {
                if ($jadwal) {
                    $jadwal->refresh();
                    if ($jadwal->lock_version !== $version) {
                        throw ValidationException::withMessages(['lock_version' => 'Jadwal sudah diperbarui oleh pengguna lain. Muat ulang halaman.']);
                    }
                    if ($jadwal->penugasan_mengajar_id !== (int) $data['penugasan_mengajar_id'] && $jadwal->sesis()->exists()) {
                        throw ValidationException::withMessages(['penugasan_mengajar_id' => 'Jadwal sudah memiliki pertemuan. Gunakan jadwal baru untuk penugasan yang berbeda.']);
                    }
                }
                $penugasan = PenugasanMengajar::query()->with(['gtk', 'kelas', 'mapel', 'semester'])->where('school_id', $data['school_id'])->findOrFail($data['penugasan_mengajar_id']);
                $data['ruangan'] = trim((string) $penugasan->kelas->ruangan);
                if ($data['ruangan'] === '') {
                    throw ValidationException::withMessages(['penugasan_mengajar_id' => 'Ruangan kelas belum diisi. Lengkapi ruangan pada Data Kelas sebelum menyimpan jadwal.']);
                }
                if ($data['is_active'] && (! $penugasan->is_active || ! $penugasan->gtk?->is_active || ! $penugasan->kelas->is_active || ! $penugasan->mapel->is_active)) {
                    throw ValidationException::withMessages(['penugasan_mengajar_id' => 'Jadwal aktif memerlukan penugasan, guru, kelas, dan mata pelajaran yang aktif.']);
                }
                if ($penugasan->kelas->tahun_ajaran_id !== $penugasan->tahun_ajaran_id || $penugasan->semester->tahun_ajaran_id !== $penugasan->tahun_ajaran_id) {
                    throw ValidationException::withMessages(['penugasan_mengajar_id' => 'Kelas dan semester penugasan harus sesuai dengan tahun ajaran.']);
                }
                if ($data['tanggal_mulai'] < $penugasan->tanggal_mulai->toDateString() || $data['tanggal_selesai'] > $penugasan->tanggal_selesai->toDateString()
                    || $data['tanggal_mulai'] < $penugasan->semester->tanggal_mulai->toDateString() || $data['tanggal_selesai'] > $penugasan->semester->tanggal_selesai->toDateString()) {
                    throw ValidationException::withMessages(['tanggal_mulai' => 'Masa berlaku jadwal harus berada dalam masa penugasan dan semester.']);
                }
                $first = Carbon::parse($data['tanggal_mulai']);
                $first->addDays(((int) $data['hari'] - $first->dayOfWeekIso + 7) % 7);
                if ($first->toDateString() > $data['tanggal_selesai']) {
                    throw ValidationException::withMessages(['hari' => 'Hari yang dipilih tidak terdapat dalam masa berlaku jadwal.']);
                }
                $candidate = new JadwalPelajaran($data);
                if ($candidate->is_active) {
                    $others = JadwalPelajaran::query()->with('penugasan')->where('school_id', $candidate->school_id)->where('is_active', true)
                        ->whereHas('penugasan', fn (Builder $query) => $query->where('is_active', true))
                        ->where('tanggal_mulai', '<=', $data['tanggal_selesai'])->where('tanggal_selesai', '>=', $data['tanggal_mulai']);
                    if ($jadwal) {
                        $others->whereKeyNot($jadwal->id);
                    }
                    $others = $others->get();
                    foreach ($others as $other) {
                        $start = Carbon::parse(max($data['tanggal_mulai'], $other->tanggal_mulai->toDateString()));
                        $start->addDays(($candidate->hari - $start->dayOfWeekIso + 7) % 7);
                        if ($other->hari !== $candidate->hari || $start->toDateString() > min($data['tanggal_selesai'], $other->tanggal_selesai->toDateString())
                            || $candidate->jam_mulai >= $other->jam_selesai || $candidate->jam_selesai <= $other->jam_mulai) {
                            continue;
                        }
                        if ($other->penugasan->gtk_id === $penugasan->gtk_id || $other->penugasan->kelas_id === $penugasan->kelas_id || $other->ruangan === $candidate->ruangan) {
                            throw ValidationException::withMessages(['jam_mulai' => 'Jadwal berbenturan dengan '.JadwalPelajaran::HARI[$other->hari].' '.substr($other->jam_mulai, 0, 5).'–'.substr($other->jam_selesai, 0, 5).' untuk guru, kelas, atau ruang yang sama.']);
                        }
                    }
                    $sameAssignment = $others->where('penugasan_mengajar_id', $penugasan->id);
                    $checkpoints = $sameAssignment->pluck('tanggal_mulai')->map(fn (Carbon $date): string => max($data['tanggal_mulai'], $date->toDateString()))->push($data['tanggal_mulai'])->unique();
                    foreach ($checkpoints as $date) {
                        $total = $candidate->jumlah_jp + $sameAssignment->filter(fn (JadwalPelajaran $other): bool => $other->tanggal_mulai->toDateString() <= $date && $other->tanggal_selesai->toDateString() >= $date)->sum('jumlah_jp');
                        if ($total > $penugasan->jp_per_minggu) {
                            throw ValidationException::withMessages(['jumlah_jp' => 'Total jadwal '.$total.' JP melebihi alokasi penugasan '.$penugasan->jp_per_minggu.' JP per minggu.']);
                        }
                    }
                    $sesis = SesiAbsensiMurid::query()->where('school_id', $candidate->school_id)->where('status', '!=', 'dibatalkan')
                        ->whereDate('tanggal', '>=', $data['tanggal_mulai'])->whereDate('tanggal', '<=', $data['tanggal_selesai'])->where('jam_mulai', '<', $candidate->jam_selesai)->where('jam_selesai', '>', $candidate->jam_mulai)->get();
                    foreach ($sesis as $sesi) {
                        if (($jadwal !== null && $sesi->jadwal_pelajaran_id === $jadwal->id) || $sesi->tanggal->dayOfWeekIso !== $candidate->hari) {
                            continue;
                        }
                        $sameManual = $sesi->jadwal_pelajaran_id === null && $sesi->kelas_id === $penugasan->kelas_id && $sesi->mapel_id === $penugasan->mapel_id
                            && $sesi->jam_mulai === $candidate->jam_mulai && $sesi->jam_selesai === $candidate->jam_selesai;
                        if (! $sameManual && ($sesi->kelas_id === $penugasan->kelas_id || $sesi->gtk_id === $penugasan->gtk_id || $sesi->ruangan === $candidate->ruangan)) {
                            throw ValidationException::withMessages(['jam_mulai' => 'Jadwal berbenturan dengan pertemuan bertanggal yang sudah tersedia.']);
                        }
                    }
                }
                $jadwal ??= new JadwalPelajaran;
                $jadwal->fill($data);
                $jadwal->lock_version = $jadwal->exists ? $jadwal->lock_version + 1 : 1;
                $jadwal->save();

                return $jadwal;
            });
        });
    }
}
