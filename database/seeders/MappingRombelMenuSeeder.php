<?php

namespace Database\Seeders;

use App\Models\SubMenu;
use App\Support\SidebarCache;
use Illuminate\Database\Seeder;

class MappingRombelMenuSeeder extends Seeder
{
    public function run(): void
    {
        $items = SubMenu::query()->whereIn('route_name', ['rombel.mapping-rombel', 'rombel.mapping-rombel.index'])->get();

        foreach ($items as $item) {
            $item->update(['dev_progress' => 100, 'dev_stage' => 'Selesai']);
            SubMenu::clearDevelopmentCache('submenu', $item->id);
        }
        if ($items->isNotEmpty()) {
            SidebarCache::flushGlobal();
        }
    }
}
