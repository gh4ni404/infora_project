<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\SubMenu;
use Illuminate\Database\Seeder;

class QrAttendanceMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $routes = ['konfigurasi-sekolah.regis-qr', 'konfigurasi-sekolah.regis-qr.index', 'absensi-kbm.qrscan', 'absensi-kbm.qrscan.index'];

        foreach ([Menu::class, SubMenu::class] as $model) {
            foreach ($model::query()->whereIn('route_name', $routes)->get() as $item) {
                $item->update(['dev_progress' => 100, 'dev_stage' => 'Selesai']);
            }
        }
    }
}
