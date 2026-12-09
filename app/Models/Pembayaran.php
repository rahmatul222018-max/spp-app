<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $fillable = ['siswa_id', 'tahun', 'jumlah', 'tanggal_bayar', 'keterangan'];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }
}