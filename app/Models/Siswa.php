<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $fillable = [
        'nis', 'nama', 'kelas', 'nama_ortu', 'no_wa_ortu', 'nominal_spp',
    ];

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function keringanans()
    {
        return $this->hasMany(Keringanan::class);
    }

    public function potonganPerBulan(int $tahun): int
    {
        $total = $this->keringanans()->where('tahun', $tahun)->get()
            ->sum(fn ($k) => $k->potonganPerBulan($this->nominal_spp));

        return min((int) $total, $this->nominal_spp);
    }

    public function ringkasanSpp(int $tahun): array
    {
        $sekarang = now('Asia/Jakarta');
        $potongan = $this->potonganPerBulan($tahun);
        $sppBersih = $this->nominal_spp - $potongan;

        $tagihan = $sppBersih * 12;
        $dibayar = (int) $this->pembayarans()->where('tahun', $tahun)->sum('jumlah');
        $bulanJalan = $tahun < $sekarang->year ? 12 : ($tahun > $sekarang->year ? 0 : $sekarang->month);

        return [
            'tagihan_kotor' => $this->nominal_spp * 12,
            'potongan' => $potongan * 12,
            'tagihan' => $tagihan,
            'dibayar' => $dibayar,
            'sisa' => max(0, $tagihan - $dibayar),
            'tunggakan' => max(0, $sppBersih * $bulanJalan - $dibayar),
        ];
    }
}