<?php

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\School;
use App\Models\SesiAbsensiMurid;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SesiAbsensiMurid>
 */
class SesiAbsensiMuridFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'kelas_id' => fn (array $attributes) => Kelas::factory()->state(['school_id' => $attributes['school_id']]),
            'mapel_id' => fn (array $attributes) => Mapel::factory()->state(['school_id' => $attributes['school_id']]),
            'tanggal' => today()->toDateString(),
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'created_by' => null,
        ];
    }
}
