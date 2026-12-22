<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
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

        // hanya siswa yang masih ditagih SPP pada tahun yang dipilih
        $siswas = Siswa::aktifPada($tahun)->with(['pembayarans' => fn ($q) => $q
            ->with('user:id,name')
            ->where('tahun', $tahun)
            ->orderBy('tanggal_bayar')
            ->orderBy('id')])
            ->orderByDesc('angkatan')->orderBy('kelas')->orderBy('nama')->get()
            ->map(fn ($s) => [
                ...$s->toArray(),
                'ringkasan' => $s->ringkasanSpp($tahun),
                'link_wa' => app(NotifikasiWa::class)->link($s, $tahun),
            ]);

        return Inertia::render('pembayaran/Index', [
            'siswas' => $siswas,
            'tahun' => $tahun,
            'wa_hasil' => session('wa_hasil'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswas,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'jumlah' => ['required', 'integer', 'min:1000'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'keterangan' => ['nullable', 'string', 'max:100'],
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);
        $tahun = (int) $data['tahun'];

        if (! $siswa->aktifPadaTahun($tahun)) {
            throw ValidationException::withMessages([
                'jumlah' => "{$siswa->nama} (angkatan {$siswa->angkatan}) tidak ditagih SPP pada tahun {$tahun}.",
            ]);
        }

        if ($data['jumlah'] > $siswa->ringkasanSpp($tahun)['sisa']) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah melebihi sisa tagihan.']);
        }

        // user_id = siapa yang mencatat transaksi ini
        $pembayaran = Pembayaran::create($data + ['user_id' => $request->user()->id]);

        // Kalau siswa punya rencana cicilan dan keterangan dikosongkan, isi otomatis supaya terlihat di riwayat
        $rencana = Cicilan::where('siswa_id', $siswa->id)->where('tahun', $tahun)->first();

        if ($rencana && trim((string) $pembayaran->keterangan) === '') {
            $info = $siswa->ringkasanSpp($tahun)['cicilan'];
            $pembayaran->update([
                'keterangan' => $info
                    ? "Cicilan SPP ({$info['lunas']}/{$info['termin']} termin lunas)"
                    : 'Cicilan SPP',
            ]);
        }

        // Kalau pembayaran ini membuat SPP lunas, pesan WA terkirim otomatis
        if ($siswa->ringkasanSpp($tahun)['sisa'] === 0) {
            $hasil = app(NotifikasiWa::class)->kirim($siswa, $tahun, true);

            return back()->with('wa_hasil', [
                'ok' => $hasil['ok'],
                'pesan' => 'SPP '.$siswa->nama.' lunas. '.$hasil['pesan'],
            ]);
        }

        return back();
    }

    public function update(Request $request, Pembayaran $pembayaran)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'integer', 'min:1000'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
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

    // Tombol "Kirim WA": sekali klik, terkirim lewat Fonnte tanpa buka tab baru
    public function kirimWa(Request $request, Siswa $siswa)
    {
        $tahun = (int) $request->input('tahun', now('Asia/Jakarta')->year);

        $hasil = app(NotifikasiWa::class)->kirim($siswa, $tahun);

        return back()->with('wa_hasil', $hasil);
    }
}
