<?php

namespace App\Http\Controllers\Rombel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Rombel\UpdateMappingRombelRequest;
use App\Models\Kelas;
use App\Models\Murid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MappingRombelController extends Controller
{
    public function index(Request $request): View
    {
        [$selectedSchool, $selectedSchoolId] = $this->resolveSchoolContext($request);

        $kelasList = Kelas::query()->untukSekolah($selectedSchoolId)->aktif()
            ->with('tahunAjaran:id,tahun')->orderByDesc('tahun_ajaran_id')->orderBy('nama')->get();
        $selectedKelasId = (int) $request->old('kelas_id', $request->query('kelas_id', 0));
        $selectedKelas = $kelasList->firstWhere('id', $selectedKelasId);
        $murids = $selectedKelas
            ? Murid::query()->untukSekolah($selectedSchoolId)->aktif()->with('kelas:id,nama')
                ->orderBy('nama_lengkap')->get(['id', 'kelas_id', 'nama_lengkap', 'nis', 'nisn'])
            : collect();
        $selectedMuridIds = (array) $request->old('murid_ids', $murids->where('kelas_id', $selectedKelasId)->pluck('id')->all());

        return view('rombel.mapping-rombel.index', compact(
            'selectedSchool', 'kelasList', 'selectedKelas', 'murids', 'selectedMuridIds',
        ));
    }

    public function update(UpdateMappingRombelRequest $request): RedirectResponse
    {
        $data = $request->validated();
        [, $selectedSchoolId] = $this->resolveSchoolContext($request);
        $kelas = Kelas::query()->untukSekolah($selectedSchoolId)->aktif()->findOrFail($data['kelas_id']);
        $this->authorizeSchool($request, $kelas->school_id);

        DB::transaction(function () use ($kelas, $data, $selectedSchoolId): void {
            $kelas->refreshForUpdate();
            $muridQuery = Murid::query()->untukSekolah($selectedSchoolId)->aktif();

            (clone $muridQuery)->untukKelas($kelas->id)->whereNotIn('id', $data['murid_ids'])
                ->update(['kelas_id' => null]);
            (clone $muridQuery)->whereIn('id', $data['murid_ids'])->update(['kelas_id' => $kelas->id]);
        });

        return redirect()->route('rombel.mapping-rombel.index', ['kelas_id' => $kelas->id])
            ->with('success', 'Mapping rombel '.$kelas->nama.' berhasil disimpan dengan '.count($data['murid_ids']).' murid aktif.');
    }
}
