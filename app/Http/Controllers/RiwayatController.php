<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RiwayatController extends Controller
{
    // Halaman "Riwayat Transaksi": semua pembayaran, terbaru di atas
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $dari = $request->query('dari');
        $sampai = $request->query('sampai');

        $query = Pembayaran::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('keterangan', 'like', "%{$q}%")
                        ->orWhereHas('siswa', fn ($s) => $s
                            ->where('nama', 'like', "%{$q}%")
                            ->orWhere('nis', 'like', "%{$q}%")
                            ->orWhere('kelas', 'like', "%{$q}%"))
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%"));
                });
            })
            ->when($dari, fn ($query) => $query->whereDate('tanggal_bayar', '>=', $dari))
            ->when($sampai, fn ($query) => $query->whereDate('tanggal_bayar', '<=', $sampai));

        $total = (int) (clone $query)->sum('jumlah');
        $jumlahTransaksi = (clone $query)->count();
        $hariIni = Pembayaran::whereDate('tanggal_bayar', now('Asia/Jakarta')->toDateString());

        $pembayarans = $query
            ->with(['siswa:id,nis,nama,kelas', 'siswa.cicilans:id,siswa_id,tahun,catatan', 'user:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('riwayat/Index', [
            'pembayarans' => $pembayarans,
            'total' => $total,
            'jumlahTransaksi' => $jumlahTransaksi,
            'hariIni' => ['jumlah' => (clone $hariIni)->count(), 'total' => (int) (clone $hariIni)->sum('jumlah')],
            'q' => $q,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }

    // Data untuk popup (ikon mata): riwayat pembayaran satu siswa
    public function siswa(Request $request, Siswa $siswa)
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);

        $pembayarans = $siswa->pembayarans()
            ->with('user:id,name')
            ->where('tahun', $tahun)
            ->orderBy('tanggal_bayar')
            ->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'tanggal_bayar' => (string) $p->tanggal_bayar,
                'created_at' => optional($p->created_at)->toIso8601String(),
                'jumlah' => $p->jumlah,
                'keterangan' => $p->keterangan,
                'petugas' => $p->user?->name,
            ]);

        return response()->json([
            'siswa' => $siswa->only(['id', 'nis', 'nama', 'kelas']),
            'tahun' => $tahun,
            'ringkasan' => $siswa->ringkasanSpp($tahun),
            'pembayarans' => $pembayarans,
        ]);
    }
}
