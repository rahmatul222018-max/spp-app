<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keringanan extends Model
{
    protected $fillable = [
        'siswa_id', 'tahun', 'kategori', 'nama', 'sumber',
        'tipe', 'nilai', 'desil', 'keterangan',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function potonganPerBulan(int $sppBulanan): int
    {
        $potongan = $this->tipe === 'persen'
            ? intdiv($sppBulanan * $this->nilai, 100)
            : $this->nilai;

        return min($potongan, $sppBulanan);
    }
}
