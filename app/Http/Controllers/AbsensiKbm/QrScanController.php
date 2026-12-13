<?php

namespace App\Http\Controllers\AbsensiKbm;

use App\Http\Controllers\Controller;
use App\Http\Requests\AbsensiKbm\StoreQrAttendanceRequest;
use App\Http\Requests\AbsensiKbm\StoreSesiAbsensiRequest;
use App\Models\AbsensiMurid;
use App\Models\AbsensiPelajaranMurid;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Murid;
use App\Models\Semester;
use App\Models\SesiAbsensiMurid;
use App\Models\TahunAjaran;
use App\Services\SesiPelajaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QrScanController extends Controller
{
    public function __construct(private SesiPelajaranService $sesiPelajaran) {}

    public function index(Request $request): View
    {
        [$selectedSchool, $schoolId] = $this->resolveSchoolContext($request);
        $cakupan = $request->query('cakupan') === 'pelajaran' ? 'pelajaran' : 'harian';
        $tanggal = (string) $request->query('tanggal', today()->toDateString());
        $dateParts = explode('-', $tanggal);
        if (count($dateParts) !== 3 || ! checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0])) {
            $tanggal = today()->toDateString();
        }
        $sessions = SesiAbsensiMurid::query()->with(['kelas:id,nama', 'mapel:id,nama'])
            ->where('school_id', $schoolId)->where('status', '!=', 'dibatalkan')->where('tanggal', '>=', $tanggal)
            ->where('tanggal', '<', Carbon::parse($tanggal)->addDay()->toDateString())->orderBy('jam_mulai')->get();
        $selectedSession = $sessions->firstWhere('id', (int) $request->query('sesi_id'));

        if ($cakupan === 'pelajaran') {
            $query = AbsensiPelajaranMurid::query()->with('murid:id,nama_lengkap,nis,kelas_id')
                ->where('sesi_absensi_murid_id', $selectedSession?->id)->orderByDesc('jam_hadir');
            $totalMurid = $selectedSession ? ($selectedSession->peserta_murid_ids !== null
                ? count($selectedSession->peserta_murid_ids)
                : Murid::query()->where('school_id', $schoolId)->where('kelas_id', $selectedSession->kelas_id)->aktif()->count()) : 0;
        } else {
            $query = AbsensiMurid::query()->with(['murid:id,nama_lengkap,nis', 'kelas:id,nama'])
                ->where('school_id', $schoolId)->padaTanggal($tanggal)->orderByDesc('updated_at');
            $totalMurid = Murid::query()->where('school_id', $schoolId)->aktif()->count();
        }
        $hadir = $cakupan === 'harian' ? (clone $query)->whereNotNull('jam_masuk')->count() : (clone $query)->count();
        $attendances = $query->paginate(15)->withQueryString();
        $qrTerdaftar = Murid::query()->where('school_id', $schoolId)->aktif()->whereNotNull('qr_token')->count();
        $kelasList = Kelas::query()->where('school_id', $schoolId)->aktif()->orderBy('nama')->get();
        $mapelList = Mapel::query()->where('school_id', $schoolId)->aktif()->orderBy('nama')->get();

        return view('absensi-kbm.qrscan.index', compact('selectedSchool', 'cakupan', 'tanggal', 'sessions', 'selectedSession', 'totalMurid', 'hadir', 'attendances', 'qrTerdaftar', 'kelasList', 'mapelList'));
    }

    public function storeSession(StoreSesiAbsensiRequest $request): RedirectResponse
    {
        [$school, $schoolId] = $this->resolveSchoolContext($request);
        $session = $this->sesiPelajaran->openManual($request->validated(), $schoolId, $request->user());

        return redirect()->route('absensi-kbm.qrscan.index', ['cakupan' => 'pelajaran', 'sesi_id' => $session->id, 'tanggal' => $session->tanggal->toDateString()])
            ->with('success', 'Sesi pelajaran berhasil dibuat. Pilih Mulai Kamera atau gunakan scanner USB.');
    }

    public function store(StoreQrAttendanceRequest $request): JsonResponse
    {
        $data = $request->validated();
        [$school, $schoolId] = $this->resolveSchoolContext($request);
        $token = substr($data['qr_code'], 10);
        $murid = Murid::query()->with('kelas:id,nama')->where('school_id', $schoolId)->aktif()->where('qr_token', $token)->first();
        if (! $murid) {
            throw ValidationException::withMessages(['qr_code' => 'QR tidak terdaftar, telah dicabut, atau murid sudah tidak aktif.']);
        }

        return Cache::lock('infora_murid_qr_'.$murid->id, 10)->block(5, function () use ($murid, $token, $request, $data, $schoolId): JsonResponse {
            return DB::transaction(function () use ($murid, $token, $request, $data, $schoolId): JsonResponse {
                $murid->refresh();
                if ($murid->school_id !== $schoolId || $murid->trashed() || ! $murid->is_active || $murid->qr_token === null || ! hash_equals($murid->qr_token, $token)) {
                    throw ValidationException::withMessages(['qr_code' => 'QR tidak terdaftar, telah dicabut, atau murid sudah tidak aktif.']);
                }

                return $data['cakupan'] === 'pelajaran'
                    ? $this->recordLesson($request, $murid, (int) $data['sesi_id'])
                    : $this->recordDaily($request, $murid, $data);
            });
        });
    }

    /** @param array{qr_code: string, cakupan: string, mode: string, jam_batas_masuk?: ?string, sesi_id?: int|string|null} $data */
    protected function recordDaily(Request $request, Murid $murid, array $data): JsonResponse
    {
        $tanggal = today()->toDateString();
        $attendance = AbsensiMurid::query()->where('school_id', $murid->school_id)->where('murid_id', $murid->id)->padaTanggal($tanggal)->first();
        $alreadyRecorded = false;
        if ($data['mode'] === 'pulang') {
            if (! $attendance?->jam_masuk) {
                throw ValidationException::withMessages(['qr_code' => "{$murid->nama_lengkap} belum tercatat absen masuk hari ini."]);
            }
            $alreadyRecorded = $attendance->jam_pulang !== null;
            if (! $alreadyRecorded) {
                $attendance->update(['jam_pulang' => now()]);
            }
        } elseif ($attendance?->jam_masuk) {
            $alreadyRecorded = true;
        } else {
            $semester = Semester::activeFor($murid->school_id);
            $status = 'hadir';
            if (! empty($data['jam_batas_masuk']) && now()->greaterThan(Carbon::parse($tanggal.' '.$data['jam_batas_masuk']))) {
                $status = 'terlambat';
            }
            $attendance ??= new AbsensiMurid;
            $attendance->fill([
                'school_id' => $murid->school_id, 'murid_id' => $murid->id, 'kelas_id' => $murid->kelas_id,
                'tahun_ajaran_id' => $semester?->tahun_ajaran_id ?? TahunAjaran::activeFor($murid->school_id)?->id,
                'semester_id' => $semester?->id, 'tanggal' => $tanggal, 'jam_masuk' => now(),
                'status' => $status, 'metode' => 'qr_code', 'recorded_by' => $request->user()->id,
            ])->save();
        }

        $payload = $this->studentPayload($murid) + [
            'id' => $attendance->id, 'tanggal' => $tanggal, 'status' => $attendance->status,
            'jam_masuk' => $attendance->jam_masuk->format('H:i:s'), 'jam_pulang' => $attendance->jam_pulang?->format('H:i:s'),
            'metode' => $attendance->metode,
        ];

        return response()->json([
            'already_recorded' => $alreadyRecorded, 'attendance' => $payload,
            'message' => $alreadyRecorded ? "{$murid->nama_lengkap} sudah tercatat absen {$data['mode']} hari ini." : "Absensi {$murid->nama_lengkap} berhasil dicatat.",
            'greeting' => $data['mode'] === 'pulang' ? "{$murid->nama_lengkap}, sudah absen pulang." : "{$murid->nama_lengkap}, hadir.",
            'recorded_count' => AbsensiMurid::query()->where('school_id', $murid->school_id)->padaTanggal($tanggal)->whereNotNull('jam_masuk')->count(),
        ], $alreadyRecorded || $data['mode'] === 'pulang' ? 200 : 201);
    }

    protected function recordLesson(Request $request, Murid $murid, int $sessionId): JsonResponse
    {
        $session = SesiAbsensiMurid::query()->with(['kelas:id,nama', 'mapel:id,nama'])
            ->where('school_id', $murid->school_id)->lockForUpdate()->findOrFail($sessionId);
        if ($session->status !== 'dibuka') {
            throw ValidationException::withMessages(['sesi_id' => 'Pertemuan belum dibuka atau sudah dibatalkan.']);
        }
        $isParticipant = $session->peserta_murid_ids !== null ? in_array($murid->id, $session->peserta_murid_ids, true) : $murid->kelas_id === $session->kelas_id;
        if (! $isParticipant) {
            throw ValidationException::withMessages(['qr_code' => 'Murid bukan anggota kelas pada sesi pelajaran ini.']);
        }
        $date = $session->tanggal->toDateString();
        $this->sesiPelajaran->assertCalendar($session->school_id, $date);
        if (! now()->betweenIncluded(Carbon::parse($date.' '.$session->jam_mulai), Carbon::parse($date.' '.$session->jam_selesai))) {
            throw ValidationException::withMessages(['sesi_id' => 'Sesi pelajaran belum dimulai atau sudah selesai.']);
        }

        $attendance = AbsensiPelajaranMurid::query()->where('sesi_absensi_murid_id', $session->id)->where('murid_id', $murid->id)->first();
        $alreadyRecorded = $attendance !== null;
        if (! $alreadyRecorded) {
            $attendance = AbsensiPelajaranMurid::create([
                'sesi_absensi_murid_id' => $session->id, 'murid_id' => $murid->id,
                'jam_hadir' => now(), 'recorded_by' => $request->user()->id,
            ]);
        }

        return response()->json([
            'already_recorded' => $alreadyRecorded,
            'attendance' => [...$this->studentPayload($murid), 'kelas_nama' => $session->kelas->nama,
                'id' => $attendance->id, 'tanggal' => $date, 'status' => 'hadir', 'metode' => 'qr_code',
                'jam_hadir' => $attendance->jam_hadir->format('H:i:s'), 'mapel_nama' => $session->mapel->nama,
            ],
            'message' => $alreadyRecorded ? "{$murid->nama_lengkap} sudah hadir pada sesi ini." : "Kehadiran {$murid->nama_lengkap} pada {$session->mapel->nama} berhasil dicatat.",
            'greeting' => "{$murid->nama_lengkap}, hadir.", 'recorded_count' => $session->absensis()->count(),
        ], $alreadyRecorded ? 200 : 201);
    }

    /** @return array{nama_lengkap: string, nis: ?string, kelas_nama: string, foto_url: ?string} */
    protected function studentPayload(Murid $murid): array
    {
        return ['nama_lengkap' => $murid->nama_lengkap, 'nis' => $murid->nis, 'kelas_nama' => $murid->kelas?->nama ?: 'Tanpa Kelas', 'foto_url' => $murid->foto_url];
    }
}
