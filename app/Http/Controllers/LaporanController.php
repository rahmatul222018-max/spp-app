<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('laporan/Index', [
            ...$this->rekap($request),
            'daftarKelas' => Siswa::orderBy('kelas')->pluck('kelas')->unique()->values(),
        ]);
    }

    public function rekapPdf(Request $request)
    {
        $data = $this->rekap($request);
        $data['pencetak'] = $request->user()?->name;

        return Pdf::loadView('laporan.rekap', $data)
            ->setPaper('a4', 'landscape')
            ->stream("Rekap-SPP-{$data['tahun']}.pdf");
    }

    public function show(Request $request, Siswa $siswa)
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        $pembayarans = $siswa->pembayarans()
            ->with('user:id,name')
            ->where('tahun', $tahun)
            ->orderBy('tanggal_bayar')
            ->orderBy('id')
            ->get();
        $ringkasan = $siswa->ringkasanSpp($tahun);

        // link orang tua (tanpa login): nama pencetak kosong, tanda tangan tetap atas nama Bagian Keuangan
        $pencetak = $request->user()?->name;

        return Pdf::loadView('laporan.spp', compact('siswa', 'tahun', 'pembayarans', 'ringkasan', 'pencetak'))
            ->stream("SPP-{$siswa->nis}-{$tahun}.pdf");
    }

    private function rekap(Request $request): array
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);
        $kelas = (string) $request->query('kelas', '');
        $status = (string) $request->query('status', '');

        $baris = Siswa::query()
            ->when($kelas !== '', fn ($q) => $q->where('kelas', $kelas))
            ->orderByDesc('angkatan')->orderBy('kelas')->orderBy('nama')->get()
            ->filter(fn ($s) => $s->aktifPadaTahun($tahun))
            ->map(function ($s) use ($tahun) {
                $r = $s->ringkasanSpp($tahun);

                return [
                    'id' => $s->id,
                    'nis' => $s->nis,
                    'nama' => $s->nama,
                    'kelas' => $s->kelas,
                    ...$r,
                    'status' => $r['sisa'] <= 0 ? 'Lunas' : ($r['tunggakan'] > 0 ? 'Menunggak' : 'Mencicil'),
                ];
            })
            ->when($status !== '', fn ($c) => $c->where('status', $status))
            ->values();

        return [
            'tahun' => $tahun,
            'kelas' => $kelas,
            'status' => $status,
            'baris' => $baris,
            'total' => [
                'tagihan' => $baris->sum('tagihan'),
                'dibayar' => $baris->sum('dibayar'),
                'sisa' => $baris->sum('sisa'),
                'tunggakan' => $baris->sum('tunggakan'),
            ],
        ];
    }
}
