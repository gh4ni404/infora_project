<?php

namespace App\Services;

use App\Models\Gtk;
use App\Models\JadwalPelajaran;
use App\Models\KalenderAkademik;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\Semester;
use App\Models\SesiAbsensiMurid;
use App\Models\User;
use App\Support\TextFormatter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SesiPelajaranService
{
    public function open(JadwalPelajaran $jadwal, string $tanggal, User $user, ?SesiAbsensiMurid $sesi = null): SesiAbsensiMurid
    {
        return Cache::lock('penugasan-mengajar:sekolah:'.$jadwal->school_id, 30)->block(5, function () use ($jadwal, $tanggal, $user, $sesi): SesiAbsensiMurid {
            return DB::transaction(fn (): SesiAbsensiMurid => $this->openScheduled($jadwal, $tanggal, $user, $sesi));
        });
    }

    /** @param array{kelas_id: int|string, mapel_id: int|string, tanggal: string, jam_mulai: string, jam_selesai: string} $data */
    public function openManual(array $data, int $schoolId, User $user): SesiAbsensiMurid
    {
        return Cache::lock('penugasan-mengajar:sekolah:'.$schoolId, 30)->block(5, function () use ($data, $schoolId, $user): SesiAbsensiMurid {
            return DB::transaction(function () use ($data, $schoolId, $user): SesiAbsensiMurid {
                $jadwal = JadwalPelajaran::query()->where('school_id', $schoolId)->berlakuPada($data['tanggal'])
                    ->where('hari', Carbon::parse($data['tanggal'])->dayOfWeekIso)
                    ->where('jam_mulai', $data['jam_mulai'].':00')->where('jam_selesai', $data['jam_selesai'].':00')
                    ->whereHas('penugasan', fn ($query) => $query->where('kelas_id', $data['kelas_id'])->where('mapel_id', $data['mapel_id']))->first();
                if ($jadwal) {
                    return $this->openScheduled($jadwal, $data['tanggal'], $user);
                }
                $this->assertCalendar($schoolId, $data['tanggal']);
                $sesi = $this->matchingSession($schoolId, $data);
                if ($sesi) {
                    if ($sesi->status === 'dibatalkan') {
                        throw ValidationException::withMessages(['tanggal' => 'Pertemuan ini sudah dibatalkan. Gunakan pertemuan penggantinya.']);
                    }

                    return $sesi;
                }
                $this->assertAvailable($schoolId, (int) $data['kelas_id'], null, '', $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']);
                $sesi = SesiAbsensiMurid::create($data + ['school_id' => $schoolId, 'created_by' => $user->id, 'status' => 'dibuka']);
                if ($data['tanggal'] === today()->toDateString()) {
                    $sesi->update(['peserta_murid_ids' => $this->participants($sesi)]);
                }

                return $sesi;
            });
        });
    }

    private function openScheduled(JadwalPelajaran $jadwal, string $tanggal, User $user, ?SesiAbsensiMurid $sesi = null): SesiAbsensiMurid
    {
        $jadwal->refresh()->load(['penugasan.gtk', 'penugasan.kelas', 'penugasan.mapel', 'penugasan.tahunAjaran', 'penugasan.semester']);
        $penugasan = $jadwal->penugasan;
        if ($sesi !== null) {
            $sesi->refresh();
            abort_unless($sesi->jadwal_pelajaran_id === $jadwal->id && $sesi->tanggal->toDateString() === $tanggal, 404);
        } else {
            $matches = $jadwal->sesis()->whereDate('tanggal', $tanggal)->whereNull('sesi_asal_id')->limit(2)->get();
            if ($matches->count() > 1) {
                throw ValidationException::withMessages(['tanggal' => 'Terdapat beberapa sesi untuk jadwal dan tanggal ini. Periksa data sesi.']);
            }
            $sesi = $matches->first();
        }
        $data = [
            'kelas_id' => $penugasan->kelas_id, 'mapel_id' => $penugasan->mapel_id,
            'tanggal' => $tanggal, 'jam_mulai' => $jadwal->jam_mulai, 'jam_selesai' => $jadwal->jam_selesai,
        ];
        $sesi ??= $this->matchingSession($jadwal->school_id, $data);
        if ($sesi?->status === 'dibatalkan' || ($sesi?->jadwal_pelajaran_id !== null && $sesi->jadwal_pelajaran_id !== $jadwal->id)) {
            throw ValidationException::withMessages(['tanggal' => 'Sesi yang sesuai sudah dibatalkan atau terhubung ke jadwal lain.']);
        }
        $this->authorizeTeacher($user, $sesi?->gtk_id ?? $penugasan->gtk_id);
        if ($tanggal !== today()->toDateString()) {
            throw ValidationException::withMessages(['tanggal' => 'Pertemuan hanya dapat dibuka pada hari pelaksanaannya.']);
        }
        $this->assertCalendar($jadwal->school_id, $tanggal);
        if ($sesi?->status === 'dibatalkan') {
            throw ValidationException::withMessages(['tanggal' => 'Pertemuan ini sudah dibatalkan. Gunakan pertemuan penggantinya.']);
        }
        if ($sesi?->jadwal_snapshot !== null) {
            if ($sesi->status === 'direncanakan') {
                $semester = Semester::findOrFail($sesi->semester_id);
                if (! Gtk::query()->whereKey($sesi->gtk_id)->where('is_active', true)->exists()
                    || ! Kelas::query()->whereKey($sesi->kelas_id)->where('is_active', true)->exists()
                    || ! Mapel::query()->whereKey($sesi->mapel_id)->where('is_active', true)->exists()
                    || $tanggal < $semester->tanggal_mulai->toDateString() || $tanggal > $semester->tanggal_selesai->toDateString()) {
                    throw ValidationException::withMessages(['tanggal' => 'Pertemuan pengganti memerlukan guru, kelas, dan mata pelajaran aktif dalam masa semester.']);
                }
                $this->assertAvailable($sesi->school_id, $sesi->kelas_id, $sesi->gtk_id, $sesi->ruangan, $tanggal, $sesi->jam_mulai, $sesi->jam_selesai, $sesi->id,
                    $sesi->jam_mulai === $jadwal->jam_mulai && $sesi->jam_selesai === $jadwal->jam_selesai && $jadwal->hari === Carbon::parse($tanggal)->dayOfWeekIso ? $jadwal->id : null);
                $sesi->update(['status' => 'dibuka', 'peserta_murid_ids' => $this->participants($sesi), 'updated_by' => $user->id]);
            }

            return $sesi;
        }
        if (! $jadwal->is_active || ! $penugasan->is_active || ! $penugasan->gtk?->is_active || ! $penugasan->kelas->is_active || ! $penugasan->mapel->is_active) {
            throw ValidationException::withMessages(['tanggal' => 'Jadwal, penugasan, guru, kelas, dan mata pelajaran harus aktif.']);
        }
        if ($jadwal->hari !== Carbon::parse($tanggal)->dayOfWeekIso || $tanggal < $jadwal->tanggal_mulai->toDateString() || $tanggal > $jadwal->tanggal_selesai->toDateString()
            || $tanggal < $penugasan->tanggal_mulai->toDateString() || $tanggal > $penugasan->tanggal_selesai->toDateString()) {
            throw ValidationException::withMessages(['tanggal' => 'Tanggal pertemuan tidak sesuai hari atau masa berlaku jadwal dan penugasan.']);
        }
        $this->assertAvailable($jadwal->school_id, $penugasan->kelas_id, $penugasan->gtk_id, $jadwal->ruangan, $tanggal, $jadwal->jam_mulai, $jadwal->jam_selesai, $sesi?->id, $jadwal->id);
        $snapshot = [
            'guru' => $penugasan->gtk->nama_lengkap, 'kelas' => $penugasan->kelas->nama, 'mapel' => $penugasan->mapel->nama,
            'tahun_ajaran' => $penugasan->tahunAjaran->tahun, 'semester' => $penugasan->semester->label_semester,
            'jumlah_jp' => $jadwal->jumlah_jp, 'ruangan' => $jadwal->ruangan,
        ];
        $sesi ??= new SesiAbsensiMurid;
        $sesi->fill($data + [
            'school_id' => $jadwal->school_id, 'jadwal_pelajaran_id' => $jadwal->id, 'penugasan_mengajar_id' => $penugasan->id,
            'tahun_ajaran_id' => $penugasan->tahun_ajaran_id, 'semester_id' => $penugasan->semester_id, 'gtk_id' => $penugasan->gtk_id,
            'ruangan' => $jadwal->ruangan, 'jadwal_snapshot' => $snapshot, 'status' => 'dibuka',
        ]);
        if (! $sesi->exists) {
            $sesi->created_by = $user->id;
        }
        $sesi->save();
        $sesi->update(['peserta_murid_ids' => $this->participants($sesi)]);

        return $sesi;
    }

    /** @param array<string, mixed> $data */
    public function change(SesiAbsensiMurid $sesi, array $data, User $user): SesiAbsensiMurid
    {
        return Cache::lock('penugasan-mengajar:sekolah:'.$sesi->school_id, 30)->block(5, function () use ($sesi, $data, $user): SesiAbsensiMurid {
            return DB::transaction(function () use ($sesi, $data, $user): SesiAbsensiMurid {
                $sesi = SesiAbsensiMurid::query()->lockForUpdate()->findOrFail($sesi->id);
                abort_unless($sesi->jadwal_pelajaran_id !== null, 404);
                $this->authorizeTeacher($user, $sesi->gtk_id);
                if ($data['tindakan'] === 'batal' && $sesi->status === 'dibatalkan') {
                    return $sesi;
                }
                $pengganti = SesiAbsensiMurid::query()->where('sesi_asal_id', $sesi->id)->first();
                if ($pengganti || $sesi->status === 'dibatalkan') {
                    throw ValidationException::withMessages(['tindakan' => 'Pertemuan sudah dibatalkan atau memiliki pengganti. Gunakan pertemuan penggantinya.']);
                }
                if ($sesi->absensis()->exists()) {
                    throw ValidationException::withMessages(['tindakan' => 'Pertemuan sudah memiliki presensi. Pembatalan ditolak untuk menjaga catatan kehadiran.']);
                }
                if ($data['tindakan'] === 'ganti') {
                    $semester = Semester::findOrFail($sesi->semester_id);
                    if ($data['tanggal'] < today()->toDateString() || $data['tanggal'] < $semester->tanggal_mulai->toDateString() || $data['tanggal'] > $semester->tanggal_selesai->toDateString()) {
                        throw ValidationException::withMessages(['tanggal' => 'Tanggal pengganti harus hari ini atau berikutnya dalam semester pertemuan asal.']);
                    }
                    $guru = Gtk::query()->pendidik()->where('school_id', $sesi->school_id)->where('is_active', true)->find($data['gtk_id']);
                    if (! $guru) {
                        throw ValidationException::withMessages(['gtk_id' => 'Guru pengganti harus pendidik aktif pada sekolah ini.']);
                    }
                    $data['ruangan'] = TextFormatter::upper(trim($data['ruangan']));
                    $this->assertCalendar($sesi->school_id, $data['tanggal']);
                    $this->assertAvailable($sesi->school_id, $sesi->kelas_id, $guru->id, $data['ruangan'], $data['tanggal'], $data['jam_mulai'], $data['jam_selesai'],
                        $sesi->id, $sesi->tanggal->toDateString() === $data['tanggal'] ? $sesi->jadwal_pelajaran_id : null);
                    $pengganti = SesiAbsensiMurid::create([
                        'school_id' => $sesi->school_id, 'kelas_id' => $sesi->kelas_id, 'mapel_id' => $sesi->mapel_id,
                        'jadwal_pelajaran_id' => $sesi->jadwal_pelajaran_id, 'penugasan_mengajar_id' => $sesi->penugasan_mengajar_id,
                        'tahun_ajaran_id' => $sesi->tahun_ajaran_id, 'semester_id' => $sesi->semester_id,
                        'sesi_asal_id' => $sesi->id, 'gtk_id' => $guru->id, 'tanggal' => $data['tanggal'],
                        'jam_mulai' => $data['jam_mulai'], 'jam_selesai' => $data['jam_selesai'], 'ruangan' => $data['ruangan'],
                        'status' => 'direncanakan', 'created_by' => $user->id, 'alasan_perubahan' => $data['alasan_perubahan'],
                        'jadwal_snapshot' => [...$sesi->jadwal_snapshot, 'guru' => $guru->nama_lengkap, 'ruangan' => $data['ruangan']],
                    ]);
                }
                $sesi->update(['status' => 'dibatalkan', 'alasan_perubahan' => $data['alasan_perubahan'], 'updated_by' => $user->id]);

                return $pengganti ?? $sesi;
            });
        });
    }

    public function authorizeTeacher(User $user, ?int $gtkId): void
    {
        abort_unless($user->isSuperAdmin() || $user->isAdmin() || ($gtkId !== null && $user->gtk?->id === $gtkId), 403);
    }

    public function assertCalendar(int $schoolId, string $tanggal): void
    {
        $libur = KalenderAkademik::query()->where('school_id', $schoolId)->where('libur_kbm', true)
            ->where('tanggal_mulai', '<=', $tanggal)->where('tanggal_selesai', '>=', $tanggal)->first();
        if ($libur) {
            throw ValidationException::withMessages(['tanggal' => 'KBM diliburkan pada tanggal ini: '.$libur->judul_kegiatan.'.']);
        }
    }

    /** @param array<string, mixed> $data */
    private function matchingSession(int $schoolId, array $data): ?SesiAbsensiMurid
    {
        $matches = SesiAbsensiMurid::query()->where('school_id', $schoolId)
            ->where('kelas_id', $data['kelas_id'])->where('mapel_id', $data['mapel_id'])->whereDate('tanggal', $data['tanggal'])
            ->where('jam_mulai', substr($data['jam_mulai'], 0, 5).':00')->where('jam_selesai', substr($data['jam_selesai'], 0, 5).':00')->limit(2)->get();
        if ($matches->count() > 1) {
            throw ValidationException::withMessages(['tanggal' => 'Terdapat beberapa sesi dengan kelas, mata pelajaran, tanggal, dan waktu yang sama. Periksa data sesi.']);
        }

        return $matches->first();
    }

    /** @return list<int> */
    private function participants(SesiAbsensiMurid $sesi): array
    {
        return Murid::query()->where('school_id', $sesi->school_id)->where('kelas_id', $sesi->kelas_id)->aktif()->pluck('id')
            ->merge($sesi->absensis()->pluck('murid_id'))->unique()->values()->all();
    }

    public function assertAvailable(int $schoolId, int $kelasId, ?int $gtkId, string $ruangan, string $tanggal, string $mulai, string $selesai, ?int $ignoreSesi = null, ?int $ignoreJadwal = null): void
    {
        $mulai = substr($mulai, 0, 5).':00';
        $selesai = substr($selesai, 0, 5).':00';
        $sessions = SesiAbsensiMurid::query()->where('school_id', $schoolId)->whereDate('tanggal', $tanggal)->where('status', '!=', 'dibatalkan')
            ->where('jam_mulai', '<', $selesai)->where('jam_selesai', '>', $mulai)->get();
        foreach ($sessions as $other) {
            if ($other->id !== $ignoreSesi && ($other->kelas_id === $kelasId || ($gtkId !== null && $other->gtk_id === $gtkId) || ($ruangan !== '' && $other->ruangan === $ruangan))) {
                throw ValidationException::withMessages(['jam_mulai' => 'Waktu pertemuan berbenturan dengan sesi lain untuk kelas, guru, atau ruang yang sama.']);
            }
        }
        $batal = SesiAbsensiMurid::query()->where('school_id', $schoolId)->whereDate('tanggal', $tanggal)->where('status', 'dibatalkan')->whereNull('sesi_asal_id')->pluck('jadwal_pelajaran_id');
        $jadwals = JadwalPelajaran::query()->with('penugasan')->where('school_id', $schoolId)->berlakuPada($tanggal)
            ->where('hari', Carbon::parse($tanggal)->dayOfWeekIso)->where('jam_mulai', '<', $selesai)->where('jam_selesai', '>', $mulai)->get();
        foreach ($jadwals as $other) {
            if ($other->id !== $ignoreJadwal && ! $batal->contains($other->id)
                && ($other->penugasan->kelas_id === $kelasId || ($gtkId !== null && $other->penugasan->gtk_id === $gtkId) || ($ruangan !== '' && $other->ruangan === $ruangan))) {
                throw ValidationException::withMessages(['jam_mulai' => 'Waktu pertemuan berbenturan dengan jadwal mingguan untuk kelas, guru, atau ruang yang sama.']);
            }
        }
    }
}
