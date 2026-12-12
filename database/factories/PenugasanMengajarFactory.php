<?php

namespace Database\Factories;

use App\Models\Gtk;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\PenugasanMengajar;
use App\Models\School;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\Tingkatan;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PenugasanMengajar> */
class PenugasanMengajarFactory extends Factory
{
    protected $model = PenugasanMengajar::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'tahun_ajaran_id' => fn (array $attributes) => TahunAjaran::factory()->create([
                'school_id' => $attributes['school_id'], 'tahun' => '2026/2027',
            ])->id,
            'semester_id' => fn (array $attributes) => Semester::create([
                'tahun_ajaran_id' => $attributes['tahun_ajaran_id'], 'semester' => 'ganjil',
                'tanggal_mulai' => '2026-07-01', 'tanggal_selesai' => '2026-12-31', 'is_active' => true,
            ])->id,
            'kelas_id' => fn (array $attributes) => Kelas::factory()->create([
                'school_id' => $attributes['school_id'], 'tahun_ajaran_id' => $attributes['tahun_ajaran_id'],
                'tingkatan_id' => Tingkatan::factory()->create(['school_id' => $attributes['school_id']])->id,
            ])->id,
            'gtk_id' => fn (array $attributes) => Gtk::factory()->create(['school_id' => $attributes['school_id']])->id,
            'mapel_id' => fn (array $attributes) => Mapel::factory()->create(['school_id' => $attributes['school_id']])->id,
            'jp_per_minggu' => 4,
            'tanggal_mulai' => fn (array $attributes) => Semester::findOrFail($attributes['semester_id'])->tanggal_mulai->toDateString(),
            'tanggal_selesai' => fn (array $attributes) => Semester::findOrFail($attributes['semester_id'])->tanggal_selesai->toDateString(),
            'is_active' => true,
            'keterangan' => null,
        ];
    }

    public function nonaktif(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
