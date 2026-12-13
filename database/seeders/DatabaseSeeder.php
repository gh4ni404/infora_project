<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            SystemMenuSeeder::class,
            QrAttendanceMenuSeeder::class,
            PenugasanMengajarMenuSeeder::class,
            JadwalPelajaranSeeder::class,
            MappingRombelMenuSeeder::class,
            MenuAccessTemplateSeeder::class,
            ProvinsiSeeder::class,
            KabupatenSeeder::class,
            KecamatanSeeder::class,
            KelurahanSeeder::class,
        ]);
    }
}
