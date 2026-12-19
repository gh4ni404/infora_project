<?php

namespace App\Services;

use App\Models\MuridFaceProfile;
use App\Models\School;
use App\Models\User;
use App\Support\ImageUploader;
use App\Support\SidebarCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SchoolDeletionService
{
    public function delete(School $school): void
    {
        $userIds = DB::transaction(function () use ($school): array {
            $school = School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();
            $users = User::query()->where('school_id', $school->id)->get(['id', 'email', 'avatar_path']);
            $userIds = $users->modelKeys();
            $filePaths = collect([$school->logo_path])->merge($users->pluck('avatar_path'));

            foreach ([
                'gtks' => ['foto_path'],
                'murids' => ['foto_path'],
                'murid_face_profiles' => ['foto_path'],
                'absensi_murids' => ['foto_masuk_path', 'foto_pulang_path'],
            ] as $table => $columns) {
                foreach ($columns as $column) {
                    $filePaths = $filePaths->merge(DB::table($table)->where('school_id', $school->id)->pluck($column));
                }
            }

            DB::table('sesi_absensi_murids')->where('school_id', $school->id)->update(['sesi_asal_id' => null]);
            DB::table('sesi_absensi_murids')->where('school_id', $school->id)->delete();
            DB::table('jadwal_pelajaran')->where('school_id', $school->id)->delete();
            DB::table('penugasan_mengajar')->where('school_id', $school->id)->delete();
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
            DB::table('password_reset_tokens')->whereIn('email', $users->pluck('email'))->delete();
            User::query()->whereIn('id', $userIds)->delete();
            $school->delete();

            foreach ($filePaths->filter()->unique() as $filePath) {
                if (! ImageUploader::delete($filePath) && Storage::disk('public')->exists($filePath)) {
                    throw new RuntimeException('Berkas sekolah gagal dihapus: '.$filePath);
                }
            }

            return $userIds;
        });

        MuridFaceProfile::clearDescriptorCache($school->id);

        foreach ($userIds as $userId) {
            SidebarCache::forgetUser($userId);
        }

    }
}
