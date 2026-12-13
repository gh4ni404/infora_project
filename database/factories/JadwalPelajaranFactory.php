<?php

namespace Database\Factories;

use App\Models\JadwalPelajaran;
use App\Models\PenugasanMengajar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JadwalPelajaran> */
class JadwalPelajaranFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'penugasan_mengajar_id' => PenugasanMengajar::factory(),
            'school_id' => fn (array $attributes) => PenugasanMengajar::findOrFail($attributes['penugasan_mengajar_id'])->school_id,
            'hari' => 1, 'jam_mulai' => '07:00', 'jam_selesai' => '08:30', 'jumlah_jp' => 2,
            'ruangan' => 'RUANG 1',
            'tanggal_mulai' => fn (array $attributes) => PenugasanMengajar::findOrFail($attributes['penugasan_mengajar_id'])->tanggal_mulai->toDateString(),
            'tanggal_selesai' => fn (array $attributes) => PenugasanMengajar::findOrFail($attributes['penugasan_mengajar_id'])->tanggal_selesai->toDateString(),
            'is_active' => true,
        ];
    }
}
