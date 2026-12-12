<?php

namespace Database\Seeders;

use App\Models\MenuAccessTemplate;
use App\Support\SidebarCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SchoolAdminTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPermissions = MenuAccessTemplate::query()->where('role_key', 'admin_sekolah')->get();

        DB::transaction(function () use ($defaultPermissions): void {
            foreach (['SD', 'SMP', 'SMA', 'SMK', 'MI', 'MTs', 'MA'] as $schoolType) {
                $roleKey = 'admin_sekolah_'.strtolower($schoolType);

                if (MenuAccessTemplate::query()->where('role_key', $roleKey)->exists()) {
                    continue;
                }

                $roleAttributes = [
                    'role_key' => $roleKey,
                    'role_name' => 'Admin '.$schoolType,
                    'role_category' => 'admin',
                ];

                if ($defaultPermissions->isEmpty()) {
                    MenuAccessTemplate::create($roleAttributes + [
                        'can_view' => false,
                        'can_create' => false,
                        'can_edit' => false,
                        'can_delete' => false,
                    ]);

                    continue;
                }

                foreach ($defaultPermissions as $permission) {
                    $permission->replicate()->fill($roleAttributes)->save();
                }
            }
        });

        SidebarCache::flushGlobal();
    }
}
