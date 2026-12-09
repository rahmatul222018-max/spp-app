<?php

namespace App\Services;

use App\Models\Siswa;
use Illuminate\Support\Facades\URL;

class NotifikasiWa
{
    public function link(Siswa $siswa, int $tahun): string
    {
        $r = $siswa->ringkasanSpp($tahun);
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');

        $path = URL::temporarySignedRoute('laporan.ortu', now()->addDays(7),
            ['siswa' => $siswa->id, 'tahun' => $tahun], false);

        $pesan = "Yth. Bapak/Ibu {$siswa->nama_ortu},\n\n"
            . "SPP {$tahun} atas nama {$siswa->nama} ({$siswa->kelas})\n"
            . ($r['potongan'] > 0 ? "Keringanan: {$rp($r['potongan'])}\n" : '')
            . "Tagihan: {$rp($r['tagihan'])}\n"
            . "Sudah dibayar: {$rp($r['dibayar'])}\n"
            . "Sisa setahun: {$rp($r['sisa'])}\n"
            . "Tunggakan s.d. bulan ini: {$rp($r['tunggakan'])}\n\n"
            . "Laporan:\n" . rtrim(config('services.fonnte.laporan_url'), '/') . $path;

        // 08xx diubah menjadi 628xx
        $nomor = preg_replace('/^0/', '62', $siswa->no_wa_ortu);

        return "https://wa.me/{$nomor}?text=" . rawurlencode($pesan);
    }
}