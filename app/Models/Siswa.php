<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    // Lama belajar (tahun). Siswa ditagih SPP sejak tahun angkatannya
    // selama 3 tahun kalender (angkatan 2024 -> tahun 2024, 2025, 2026).
    public const LAMA_STUDI = 3;

    protected $fillable = [
        'nis', 'nama', 'kelas', 'angkatan', 'nama_ortu', 'no_wa_ortu', 'nominal_spp',
    ];

    protected $casts = [
        'angkatan' => 'integer',
    ];

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function keringanans()
    {
        return $this->hasMany(Keringanan::class);
    }

    public function cicilans()
    {
        return $this->hasMany(Cicilan::class);
    }

    /* ---------- angkatan ---------- */

    // Siswa yang masih ditagih SPP pada tahun tertentu.
    // Siswa tanpa angkatan (data lama) dianggap berlaku di semua tahun.
    public function scopeAktifPada($query, int $tahun)
    {
        return $query->where(function ($q) use ($tahun) {
            $q->whereNull('angkatan')
                ->orWhere(fn ($w) => $w
                    ->where('angkatan', '<=', $tahun)
                    ->where('angkatan', '>', $tahun - self::LAMA_STUDI));
        });
    }

    public function aktifPadaTahun(int $tahun): bool
    {
        return $this->angkatan === null
            || ($this->angkatan <= $tahun && $this->angkatan > $tahun - self::LAMA_STUDI);
    }

    // Menebak tahun masuk dari kelas: "12 IPA 1" atau "XII-1" -> angkatan 2 tahun lalu, dst.
    // Tahun ajaran baru dimulai bulan Juli.
    public static function angkatanDariKelas(?string $kelas, ?Carbon $sekarang = null): ?int
    {
        $kelas = strtoupper(trim((string) $kelas));

        if (preg_match('/^(XII|XI|X)\b/', $kelas, $m)) {
            $tingkat = ['X' => 10, 'XI' => 11, 'XII' => 12][$m[1]];
        } elseif (preg_match('/^(\d{1,2})/', $kelas, $m)) {
            $tingkat = (int) $m[1];
        } else {
            return null;
        }

        if ($tingkat < 10 || $tingkat > 12) {
            return null;
        }

        $sekarang ??= now('Asia/Jakarta');
        $tahunAjaran = $sekarang->month >= 7 ? $sekarang->year : $sekarang->year - 1;

        return $tahunAjaran - ($tingkat - 10);
    }

    /* ---------- tagihan ---------- */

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

        $sisa = max(0, $tagihan - $dibayar);
        $tunggakan = max(0, $sppBersih * $bulanJalan - $dibayar);

        // Kalau siswa punya rencana cicilan, tunggakan dihitung dari termin yang lewat jatuh tempo
        $cicilan = $this->cicilans()->where('tahun', $tahun)->first();
        $infoCicilan = null;

        if ($cicilan) {
            $jadwal = $cicilan->jadwal($dibayar);
            $tunggakan = $sisa > 0 ? $cicilan->tunggakan($dibayar) : 0;
            $infoCicilan = [
                'termin' => count($jadwal),
                'lunas' => count(array_filter($jadwal, fn ($t) => $t['status'] === 'Lunas')),
                'terlambat' => count(array_filter($jadwal, fn ($t) => $t['status'] === 'Terlambat')),
            ];
        }

        return [
            'tagihan_kotor' => $this->nominal_spp * 12,
            'potongan' => $potongan * 12,
            'tagihan' => $tagihan,
            'dibayar' => $dibayar,
            'sisa' => $sisa,
            'tunggakan' => $tunggakan,
            'status' => $sisa <= 0 ? 'Lunas' : ($tunggakan > 0 ? 'Menunggak' : 'Mencicil'),
            'cicilan' => $infoCicilan,
        ];
    }
}
