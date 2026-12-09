<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Siswa;
use App\Services\NotifikasiWa;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);

        $siswas = Siswa::with(['pembayarans' => fn ($q) => $q->where('tahun', $tahun)->orderBy('tanggal_bayar')])
            ->orderBy('kelas')->orderBy('nama')->get()
            ->map(fn ($s) => [
                ...$s->toArray(),
                'ringkasan' => $s->ringkasanSpp($tahun),
                'link_wa' => app(NotifikasiWa::class)->link($s, $tahun),
            ]);

        return Inertia::render('pembayaran/Index', compact('siswas', 'tahun'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswas,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'integer', 'min:1000'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:' . now('Asia/Jakarta')->toDateString()],
            'keterangan' => ['nullable', 'string', 'max:100'],
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);

        if ($data['jumlah'] > $siswa->ringkasanSpp((int) $data['tahun'])['sisa']) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi sisa tagihan.']);
        }

        Pembayaran::create($data);

        return back();
    }

    public function update(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1000'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:' . now('Asia/Jakarta')->toDateString()],
            'keterangan' => ['nullable', 'string', 'max:100'],
        ]);

        $batas = $pembayaran->siswa->ringkasanSpp($pembayaran->tahun)['sisa'] + $pembayaran->jumlah;

        if ($data['jumlah'] > $batas) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi sisa tagihan.']);
        }

        $pembayaran->update($data);

        return back();
    }

    public function destroy(Pembayaran $pembayaran)
    {
        $pembayaran->delete();

        return back();
    }
}