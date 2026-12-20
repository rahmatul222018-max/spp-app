<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Siswa;
use Inertia\Inertia;

class RingkasanController extends Controller
{
    public function __invoke()
    {
        $sekarang = now('Asia/Jakarta');
        $tahun = $sekarang->year;

        // hanya siswa yang masih ditagih SPP pada tahun ini (sesuai angkatan)
        $siswas = Siswa::aktifPada($tahun)->get()->map(function ($s) use ($tahun) {
            $r = $s->ringkasanSpp($tahun);

            return [
                'id' => $s->id,
                'nama' => $s->nama,
                'kelas' => $s->kelas,
                ...$r,
                'status' => $r['sisa'] <= 0 ? 'Lunas' : ($r['tunggakan'] > 0 ? 'Menunggak' : 'Mencicil'),
            ];
        });

        $penunggak = $siswas->where('tunggakan', '>', 0)->sortByDesc('tunggakan');

        // uang masuk per bulan (Januari sampai Desember)
        $perBulan = array_fill(0, 12, 0);
        Pembayaran::whereBetween('tanggal_bayar', ["{$tahun}-01-01", "{$tahun}-12-31"])
            ->get(['tanggal_bayar', 'jumlah'])
            ->each(function ($p) use (&$perBulan) {
                $perBulan[(int) substr($p->tanggal_bayar, 5, 2) - 1] += $p->jumlah;
            });

        return Inertia::render('Dashboard', [
            'tahun' => $tahun,
            'jumlahSiswa' => $siswas->count(),
            'masukBulanIni' => $perBulan[$sekarang->month - 1],
            'totalTunggakan' => $penunggak->sum('tunggakan'),
            'jumlahPenunggak' => $penunggak->count(),
            'totalTagihan' => $siswas->sum('tagihan'),
            'totalDibayar' => $siswas->sum('dibayar'),
            'perBulan' => $perBulan,
            'statusSiswa' => [
                'Lunas' => $siswas->where('status', 'Lunas')->count(),
                'Mencicil' => $siswas->where('status', 'Mencicil')->count(),
                'Menunggak' => $siswas->where('status', 'Menunggak')->count(),
            ],
            'penunggak' => $penunggak->take(5)->values(),
            'terbaru' => Pembayaran::with('siswa')->latest()->take(5)->get(),
        ]);
    }
}
