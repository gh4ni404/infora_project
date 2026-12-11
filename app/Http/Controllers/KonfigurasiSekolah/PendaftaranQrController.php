e<?php

namespace App\Http\Controllers\KonfigurasiSekolah;

use App\Http\Controllers\Controller;
use App\Http\Requests\KonfigurasiSekolah\StoreQrRegistrationRequest;
use App\Models\Kelas;
use App\Models\Murid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PendaftaranQrController extends Controller
{
    public function index(Request $request): View
    {
        [$selectedSchool, $schoolId] = $this->resolveSchoolContext($request);
        $base = Murid::query()->where('school_id', $schoolId)->aktif();
        $totalMurid = (clone $base)->count();
        $terdaftar = (clone $base)->whereNotNull('qr_token')->count();
        $query = (clone $base)->with('kelas:id,nama')->orderBy('nama_lengkap');

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(fn (Builder $query) => $query->where('nama_lengkap', 'like', "%{$search}%")
                ->orWhere('nisn', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%"));
        }
        if ($request->filled('kelas_id')) {
            $query->where('kelas_id', (int) $request->query('kelas_id'));
        }
        if ($request->query('qr_status') === 'terdaftar') {
            $query->whereNotNull('qr_token');
        } elseif ($request->query('qr_status') === 'belum') {
            $query->whereNull('qr_token');
        }

        $perPageInput = (string) $request->query('per_page', '15');
        $perPage = match ($perPageInput) {
            '30' => 30, '90' => 90, 'semua', 'all' => 1000, default => 15,
        };
        $murids = $query->paginate($perPage)->withQueryString();
        $kelasList = Kelas::query()->where('school_id', $schoolId)->aktif()->orderBy('nama')->get();
        $muridOptions = (clone $base)->whereNull('qr_token')->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'nis']);

        return view('konfigurasi-sekolah.regis-qr.index', compact('selectedSchool', 'totalMurid', 'terdaftar', 'murids', 'kelasList', 'muridOptions', 'perPageInput'));
    }

    public function store(StoreQrRegistrationRequest $request): RedirectResponse
    {
        $murid = Murid::findOrFail($request->validated('murid_id'));
        $this->authorizeSchool($request, $murid->school_id);
        Cache::lock('infora_murid_qr_'.$murid->id, 10)->block(5, function () use ($murid): void {
            $murid->refresh();
            if ($murid->qr_token === null) {
                $murid->update(['qr_token' => Str::random(48), 'qr_registered_at' => now()]);
            }
        });

        return redirect()->route('konfigurasi-sekolah.regis-qr.index')->with('success', "QR {$murid->nama_lengkap} siap digunakan. Pilih Lihat QR untuk mengunduhnya.");
    }

    public function show(Request $request, Murid $murid): JsonResponse
    {
        [$school, $schoolId] = $this->resolveSchoolContext($request);
        abort_unless($murid->school_id === $schoolId && $murid->is_active && $murid->qr_token !== null, 404);
        $murid->loadMissing('kelas:id,nama');

        return response()->json([
            'nama_lengkap' => $murid->nama_lengkap, 'nis' => $murid->nis, 'nisn' => $murid->nisn,
            'kelas_nama' => $murid->kelas?->nama ?: 'Tanpa Kelas', 'school_name' => $school->name,
            'qr_code' => 'INFORA:QR:'.$murid->qr_token,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, Murid $murid): RedirectResponse
    {
        [$school, $schoolId] = $this->resolveSchoolContext($request);
        abort_unless($murid->school_id === $schoolId && $murid->is_active && $murid->qr_token !== null, 404);
        Cache::lock('infora_murid_qr_'.$murid->id, 10)->block(5, fn () => $murid->update([
            'qr_token' => Str::random(48), 'qr_registered_at' => now(),
        ]));

        return redirect()->route('konfigurasi-sekolah.regis-qr.index')->with('success', 'QR baru dibuat. QR lama tidak dapat digunakan lagi.');
    }

    public function destroy(Request $request, Murid $murid): RedirectResponse
    {
        [$school, $schoolId] = $this->resolveSchoolContext($request);
        abort_unless($murid->school_id === $schoolId, 404);
        Cache::lock('infora_murid_qr_'.$murid->id, 10)->block(5, fn () => $murid->update(['qr_token' => null, 'qr_registered_at' => null]));

        return redirect()->route('konfigurasi-sekolah.regis-qr.index')->with('success', "QR {$murid->nama_lengkap} berhasil dicabut.");
    }
}
