<?php

namespace App\Models;

use Database\Factories\SesiAbsensiMuridFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiAbsensiMurid extends Model
{
    /** @use HasFactory<SesiAbsensiMuridFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['school_id', 'kelas_id', 'mapel_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'created_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['school_id' => 'integer', 'kelas_id' => 'integer', 'mapel_id' => 'integer', 'tanggal' => 'date'];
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
