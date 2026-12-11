<?php

namespace Database\Factories;

use App\Models\AbsensiPelajaranMurid;
use App\Models\Murid;
use App\Models\SesiAbsensiMurid;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AbsensiPelajaranMurid>
 */
class AbsensiPelajaranMuridFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sesi_absensi_murid_id' => SesiAbsensiMurid::factory(),
            'murid_id' => fn (array $attributes) => Murid::factory()->state([
                'school_id' => SesiAbsensiMurid::findOrFail($attributes['sesi_absensi_murid_id'])->school_id,
                'kelas_id' => SesiAbsensiMurid::findOrFail($attributes['sesi_absensi_murid_id'])->kelas_id,
            ]),
            'jam_hadir' => now(),
            'recorded_by' => null,
        ];
    }
}
