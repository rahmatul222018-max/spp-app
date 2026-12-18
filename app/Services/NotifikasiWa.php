<?php

namespace App\Services;

use App\Models\Siswa;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;

class NotifikasiWa
{
    // Isi pesan: ringkasan SPP + riwayat pembayaran + link laporan
    public function pesan(Siswa $siswa, int $tahun, bool $lunas = false): string
    {
        $r = $siswa->ringkasanSpp($tahun);
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');

        $path = URL::temporarySignedRoute('laporan.ortu', now()->addDays(7),
            ['siswa' => $siswa->id, 'tahun' => $tahun], false);

        $riwayat = $siswa->pembayarans()
            ->where('tahun', $tahun)
            ->orderBy('tanggal_bayar')
            ->orderBy('id')
            ->get()
            ->slice(-10)   // paling banyak 10 pembayaran terakhir
            ->values()
            ->map(fn ($p, $i) => ($i + 1) . '. ' . Carbon::parse($p->tanggal_bayar)->format('d/m/Y') . ' - ' . $rp($p->jumlah))
            ->implode("\n");

        $judul = $lunas
            ? "SPP {$tahun} atas nama {$siswa->nama} ({$siswa->kelas}) telah *LUNAS*. Terima kasih atas pembayarannya.\n"
            : "SPP {$tahun} atas nama {$siswa->nama} ({$siswa->kelas})\n";

        return "Yth. Bapak/Ibu {$siswa->nama_ortu},\n\n"
            . $judul
            . ($r['potongan'] > 0 ? "Keringanan: {$rp($r['potongan'])}\n" : '')
            . "Tagihan: {$rp($r['tagihan'])}\n"
            . "Sudah dibayar: {$rp($r['dibayar'])}\n"
            . "Sisa setahun: {$rp($r['sisa'])}\n"
            . "Tunggakan s.d. bulan ini: {$rp($r['tunggakan'])}\n"
            . ($riwayat !== '' ? "\nRiwayat pembayaran:\n{$riwayat}\n" : '')
            . "\nLaporan lengkap:\n" . rtrim(config('services.fonnte.laporan_url'), '/') . $path
            . "\n\nSMAN 2 Batusangkar";
    }

    // Cadangan: link wa.me (dibuka manual di tab baru)
    public function link(Siswa $siswa, int $tahun): string
    {
        $nomor = preg_replace('/^0/', '62', $siswa->no_wa_ortu);

        return "https://wa.me/{$nomor}?text=" . rawurlencode($this->pesan($siswa, $tahun));
    }

    // Kirim langsung lewat Fonnte (sekali klik, tanpa buka tab baru)
    public function kirim(Siswa $siswa, int $tahun, bool $lunas = false): array
    {
        $token = config('services.fonnte.token');

        if (! $token) {
            return ['ok' => false, 'pesan' => 'Token Fonnte belum diisi di file .env (FONNTE_TOKEN).'];
        }

        try {
            $res = Http::withHeaders(['Authorization' => $token])
                ->timeout(20)
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target' => $siswa->no_wa_ortu,
                    'message' => $this->pesan($siswa, $tahun, $lunas),
                    'countryCode' => '62',
                ]);

            $json = $res->json();

            if ($res->successful() && ($json['status'] ?? false)) {
                return ['ok' => true, 'pesan' => "Pesan WA terkirim ke {$siswa->nama_ortu} ({$siswa->no_wa_ortu})."];
            }

            return ['ok' => false, 'pesan' => 'Fonnte menolak: ' . ($json['reason'] ?? $res->body())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'pesan' => 'Gagal terhubung ke Fonnte: ' . $e->getMessage()];
        }
    }
}
