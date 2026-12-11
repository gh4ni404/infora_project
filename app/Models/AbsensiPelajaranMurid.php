<?php

namespace App\Models;

use Database\Factories\AbsensiPelajaranMuridFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiPelajaranMurid extends Model
{
    /** @use HasFactory<AbsensiPelajaranMuridFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['sesi_absensi_murid_id', 'murid_id', 'jam_hadir', 'recorded_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['jam_hadir' => 'datetime'];
    }

    /** @return BelongsTo<SesiAbsensiMurid, $this> */
    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiAbsensiMurid::class, 'sesi_absensi_murid_id');
    }

    /** @return BelongsTo<Murid, $this> */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class);
    }
}
