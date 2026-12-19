<?php

namespace App\Support;

use App\Models\MenuAccessTemplate;
use App\Models\School;
use App\Models\User;
use App\Models\UserMenuPermission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAccountManager
{
    /**
     * Membuat atau menyinkronkan akun administrator sekolah berdasarkan data sekolah.
     */
    public static function createOrSyncAdmin(School $school, bool $resetPermissions = false): User
    {
        return DB::transaction(function () use ($school, $resetPermissions): User {
            $user = User::query()
                ->where('school_id', $school->id)
                ->where('user_type', 'admin')
                ->lockForUpdate()
                ->first();
            $usernameOwner = User::query()->where('username', $school->npsn)->lockForUpdate()->first();

            if ($usernameOwner && $usernameOwner->id !== $user?->id) {
                if (! $user && $usernameOwner->user_type === 'admin' && $usernameOwner->school_id === null) {
                    $user = $usernameOwner;
                } else {
                    throw ValidationException::withMessages([
                        'npsn' => "Username admin {$school->npsn} sudah digunakan oleh akun lain. Periksa akun tersebut sebelum menyinkronkan admin sekolah.",
                    ]);
                }
            }

            $isNew = false;

            if ($user) {
                $user->update([
                    'name' => 'Admin '.$school->name,
                    'username' => $school->npsn,
                    'school_id' => $school->id,
                    'is_active' => $school->is_active,
                ]);
            } else {
                $user = User::create([
                    'name' => 'Admin '.$school->name,
                    'username' => $school->npsn,
                    'password' => Hash::make($school->npsn),
                    'user_type' => 'admin',
                    'school_id' => $school->id,
                    'is_active' => $school->is_active,
                ]);
                $isNew = true;
            }

            // Terapkan izin bawaan hanya jika user baru dibuat, diminta eksplisit (reset),
            // atau jika akun admin tersebut belum memiliki konfigurasi izin menu sama sekali.
            if ($isNew || $resetPermissions || $user->menuPermissions()->doesntExist()) {
                static::applyDefaultPermissions($user);
            }

            return $user;
        });
    }

    /**
     * Mereset kata sandi akun admin sekolah kembali ke NPSN bawaan.
     */
    public static function resetAdminPassword(School $school): ?User
    {
        $user = User::query()
            ->where('school_id', $school->id)
            ->where('user_type', 'admin')
            ->first();

        if ($user) {
            $user->update([
                'password' => Hash::make($school->npsn),
            ]);
        }

        return $user;
    }

    /**
     * Menyalin matriks hak akses admin sesuai jenjang sekolah ke akun user.
     */
    public static function applyDefaultPermissions(User $user): void
    {
        $schoolType = strtolower(trim($user->school?->school_type ?? ''));
        $templates = MenuAccessTemplate::query()
            ->where('role_key', 'admin_sekolah_'.$schoolType)
            ->get();

        if ($templates->isEmpty()) {
            $templates = MenuAccessTemplate::query()->where('role_key', 'admin_sekolah')->get();
        }

        if ($templates->isEmpty()) {
            return;
        }

        // Hapus izin lama dan pasang izin bawaan dari template
        $user->menuPermissions()->delete();

        foreach ($templates as $tmpl) {
            UserMenuPermission::create([
                'user_id' => $user->id,
                'menu_id' => $tmpl->menu_id,
                'sub_menu_id' => $tmpl->sub_menu_id,
                'can_view' => (bool) $tmpl->can_view,
                'can_create' => (bool) $tmpl->can_create,
                'can_edit' => (bool) $tmpl->can_edit,
                'can_delete' => (bool) $tmpl->can_delete,
            ]);
        }

        SidebarCache::forgetUser($user->id);
    }
}
