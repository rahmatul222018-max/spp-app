<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Hitungan jadwal cicilan SPP (murni PHP, tanpa database).
 */
class JadwalCicilan
{
    /**
     * Membagi total ke beberapa termin. Termin biasa dibulatkan ke kelipatan Rp 1.000,
     * termin terakhir menampung sisanya sehingga jumlahnya selalu pas.
     *
     * @return list<int>
     */
    public static function bagi(int $total, int $termin): array
    {
        $termin = max(1, $termin);
        $dasar = intdiv($total, $termin);

        if ($dasar >= 1000) {
            $dasar = intdiv($dasar, 1000) * 1000;
        }

        $hasil = array_fill(0, $termin, $dasar);
        $hasil[$termin - 1] = $total - $dasar * ($termin - 1);

        return $hasil;
    }

    /**
     * Daftar termin beserta status tiap termin.
     * Status: Lunas (sudah tertutup pembayaran), Terlambat (lewat jatuh tempo), Belum.
     *
     * @return list<array{ke:int, jatuh_tempo:string, nominal:int, kumulatif:int, status:string}>
     */
    public static function jadwal(int $total, int $termin, string $mulai, int $terbayar, ?string $hariIni = null): array
    {
        $hariIni ??= (new DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $awal = new DateTimeImmutable($mulai);
        $hari = (int) $awal->format('j');

        $baris = [];
        $kumulatif = 0;

        foreach (self::bagi($total, $termin) as $i => $nominal) {
            // tambah i bulan tanpa "meluber" (31 Jan + 1 bulan = 28/29 Feb, bukan Maret)
            $bulan = $awal->modify('first day of this month')->modify("+{$i} month");
            $tanggal = $bulan->setDate(
                (int) $bulan->format('Y'),
                (int) $bulan->format('n'),
                min($hari, (int) $bulan->format('t')),
            )->format('Y-m-d');

            $kumulatif += $nominal;

            $baris[] = [
                'ke' => $i + 1,
                'jatuh_tempo' => $tanggal,
                'nominal' => $nominal,
                'kumulatif' => $kumulatif,
                'status' => $terbayar >= $kumulatif ? 'Lunas' : ($tanggal <= $hariIni ? 'Terlambat' : 'Belum'),
            ];
        }

        return $baris;
    }

    /**
     * Jumlah yang seharusnya sudah dibayar sampai hari ini dan belum dibayar.
     *
     * @param  list<array{ke:int, jatuh_tempo:string, nominal:int, kumulatif:int, status:string}>  $jadwal
     */
    public static function tunggakan(array $jadwal, int $terbayar, ?string $hariIni = null): int
    {
        $hariIni ??= (new DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $wajib = 0;

        foreach ($jadwal as $t) {
            if ($t['jatuh_tempo'] <= $hariIni) {
                $wajib = $t['kumulatif'];
            }
        }

        return max(0, $wajib - $terbayar);
    }
}
