<?php

namespace App\Models;

use Database\Factories\PenugasanMengajarFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanMengajar extends Model
{
    /** @use HasFactory<PenugasanMengajarFactory> */
    use HasFactory;

    protected $table = 'penugasan_mengajar';

    /** @var list<string> */
    protected $fillable = [
        'school_id', 'tahun_ajaran_id', 'semester_id', 'kelas_id', 'gtk_id', 'mapel_id',
        'jp_per_minggu', 'tanggal_mulai', 'tanggal_selesai', 'is_active', 'keterangan',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'school_id' => 'integer',
            'tahun_ajaran_id' => 'integer',
            'semester_id' => 'integer',
            'kelas_id' => 'integer',
            'gtk_id' => 'integer',
            'mapel_id' => 'integer',
            'jp_per_minggu' => 'integer',
            'tanggal_mulai' => 'date:Y-m-d',
            'tanggal_selesai' => 'date:Y-m-d',
            'is_active' => 'boolean',
            'lock_version' => 'integer',
        ];
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<Gtk, $this> */
    public function gtk(): BelongsTo
    {
        return $this->belongsTo(Gtk::class);
    }

    /** @return BelongsTo<Mapel, $this> */
    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    /** @param Builder<PenugasanMengajar> $query */
    public function scopeUntukSekolah(Builder $query, int $schoolId): Builder
    {
        return $query->where('school_id', $schoolId);
    }
}
