<?php

namespace App\Models;

use App\Support\TextFormatter;
use Database\Factories\JadwalPelajaranFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPelajaran extends Model
{
    /** @use HasFactory<JadwalPelajaranFactory> */
    use HasFactory;

    public const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $table = 'jadwal_pelajaran';

    /** @var list<string> */
    protected $fillable = [
        'school_id', 'penugasan_mengajar_id', 'hari', 'jam_mulai', 'jam_selesai',
        'jumlah_jp', 'ruangan', 'tanggal_mulai', 'tanggal_selesai', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'school_id' => 'integer', 'penugasan_mengajar_id' => 'integer', 'hari' => 'integer',
            'jumlah_jp' => 'integer', 'tanggal_mulai' => 'date:Y-m-d', 'tanggal_selesai' => 'date:Y-m-d',
            'is_active' => 'boolean', 'lock_version' => 'integer',
        ];
    }

    protected function ruangan(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => TextFormatter::upper(trim($value)));
    }

    protected function jamMulai(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => substr($value, 0, 5).':00');
    }

    protected function jamSelesai(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => substr($value, 0, 5).':00');
    }

    /** @return BelongsTo<PenugasanMengajar, $this> */
    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(PenugasanMengajar::class, 'penugasan_mengajar_id');
    }

    /** @return HasMany<SesiAbsensiMurid, $this> */
    public function sesis(): HasMany
    {
        return $this->hasMany(SesiAbsensiMurid::class, 'jadwal_pelajaran_id');
    }

    /** @param Builder<JadwalPelajaran> $query */
    public function scopeBerlakuPada(Builder $query, string $tanggal): Builder
    {
        return $query->where('is_active', true)->whereHas('penugasan', fn (Builder $penugasan) => $penugasan->where('is_active', true))
            ->where('tanggal_mulai', '<=', $tanggal)->where('tanggal_selesai', '>=', $tanggal);
    }
}
