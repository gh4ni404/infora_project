<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pelajaran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('penugasan_mengajar_id')->constrained('penugasan_mengajar')->restrictOnDelete();
            $table->unsignedTinyInteger('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedTinyInteger('jumlah_jp');
            $table->string('ruangan', 100);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();
            $table->index(['school_id', 'hari', 'is_active']);
        });

        Schema::table('sesi_absensi_murids', function (Blueprint $table): void {
            $table->foreignId('jadwal_pelajaran_id')->nullable()->constrained('jadwal_pelajaran')->restrictOnDelete();
            $table->foreignId('penugasan_mengajar_id')->nullable()->constrained('penugasan_mengajar')->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semester')->restrictOnDelete();
            $table->foreignId('gtk_id')->nullable()->constrained('gtks')->restrictOnDelete();
            $table->foreignId('sesi_asal_id')->nullable()->constrained('sesi_absensi_murids')->restrictOnDelete();
            $table->string('ruangan', 100)->nullable();
            $table->string('status', 20)->default('dibuka');
            $table->json('peserta_murid_ids')->nullable();
            $table->json('jadwal_snapshot')->nullable();
            $table->text('alasan_perubahan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['jadwal_pelajaran_id', 'tanggal']);
        });
    }

    /**
     * Rollback removes schedule links and snapshots; existing sessions and attendance remain.
     */
    public function down(): void
    {
        Schema::table('sesi_absensi_murids', function (Blueprint $table): void {
            foreach (['jadwal_pelajaran_id', 'penugasan_mengajar_id', 'tahun_ajaran_id', 'semester_id', 'gtk_id', 'sesi_asal_id', 'updated_by'] as $column) {
                $table->dropForeign([$column]);
            }
            $table->dropIndex(['jadwal_pelajaran_id', 'tanggal']);
            $table->dropColumn([
                'jadwal_pelajaran_id', 'penugasan_mengajar_id', 'tahun_ajaran_id', 'semester_id', 'gtk_id', 'sesi_asal_id',
                'ruangan', 'status', 'peserta_murid_ids', 'jadwal_snapshot', 'alasan_perubahan', 'updated_by',
            ]);
        });
        Schema::drop('jadwal_pelajaran');
    }
};
