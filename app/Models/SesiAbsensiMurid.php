<?php

namespace App\Models;

use Database\Factories\SesiAbsensiMuridFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiAbsensiMurid extends Model
{
    /** @use HasFactory<SesiAbsensiMuridFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'school_id', 'kelas_id', 'mapel_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'created_by',
        'jadwal_pelajaran_id', 'penugasan_mengajar_id', 'tahun_ajaran_id', 'semester_id', 'gtk_id',
        'sesi_asal_id', 'ruangan', 'status', 'peserta_murid_ids', 'jadwal_snapshot', 'alasan_perubahan', 'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'school_id' => 'integer', 'kelas_id' => 'integer', 'mapel_id' => 'integer', 'tanggal' => 'date',
            'jadwal_pelajaran_id' => 'integer', 'penugasan_mengajar_id' => 'integer', 'tahun_ajaran_id' => 'integer',
            'semester_id' => 'integer', 'gtk_id' => 'integer', 'sesi_asal_id' => 'integer',
            'peserta_murid_ids' => 'array', 'jadwal_snapshot' => 'array',
        ];
    }

    protected function jamMulai(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => substr($value, 0, 5).':00');
    }

    protected function jamSelesai(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => substr($value, 0, 5).':00');
    }

    /** @return BelongsTo<JadwalPelajaran, $this> */
    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPelajaran::class, 'jadwal_pelajaran_id');
    }

    /** @return BelongsTo<Gtk, $this> */
    public function gtk(): BelongsTo
    {
        return $this->belongsTo(Gtk::class);
    }

    /** @return BelongsTo<SesiAbsensiMurid, $this> */
    public function asal(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sesi_asal_id');
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<Mapel, $this> */
    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    /** @return HasMany<AbsensiPelajaranMurid, $this> */
    public function absensis(): HasMany
    {
        return $this->hasMany(AbsensiPelajaranMurid::class);
    }
}
