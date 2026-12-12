<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penugasan_mengajar', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semester')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('gtk_id')->constrained('gtks')->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mapel')->restrictOnDelete();
            $table->unsignedTinyInteger('jp_per_minggu');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->boolean('is_active')->default(true);
            $table->text('keterangan')->nullable();
            $table->unsignedInteger('lock_version')->default(1);
            $table->timestamps();

            $table->index(['school_id', 'tahun_ajaran_id', 'semester_id']);
            $table->index(['gtk_id', 'kelas_id', 'mapel_id', 'semester_id'], 'penugasan_mengajar_lingkup_index');
        });
    }

    public function down(): void
    {
        Schema::drop('penugasan_mengajar');
    }
};
