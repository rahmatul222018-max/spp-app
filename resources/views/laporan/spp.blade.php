<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        th { background: #d4f7b0; color: #1a4d00; }
        table { width: 100%; border-collapse: collapse; margin: 12px 0; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
    </style>
</head>
<body>
    <h2>Laporan Pembayaran SPP {{ $tahun }}</h2>
    <p>{{ $siswa->nama }} (NIS {{ $siswa->nis }}), kelas {{ $siswa->kelas }}</p>

    <table>
    <tr>
        <td style="border:none; border-bottom:3px solid #2e8b00; width:70px; padding:6px 6px 8px 0;">
            <img src="{{ public_path('logo-sman2.png') }}" width="60">
        </td>
        <td style="border:none; border-bottom:3px solid #2e8b00; padding:6px 0 8px 0;">
            <div style="font-size:16px; font-weight:bold; color:#1a4d00;">SMA NEGERI 2 BATUSANGKAR</div>
            <div style="font-size:11px;">Bagian Keuangan, Sistem Notifikasi Pembayaran SPP</div>
        </td>
    </tr>
</table>

    <table>
        <tr><th>No</th><th>Tanggal</th><th>Jumlah</th><th>Keterangan</th></tr>
        @forelse ($pembayarans as $p)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $p->tanggal_bayar }}</td>
                <td>Rp {{ number_format($p->jumlah, 0, ',', '.') }}</td>
                <td>{{ $p->keterangan ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada pembayaran.</td></tr>
        @endforelse
    </table>

    @if ($ringkasan['potongan'] > 0)
        <p>Tagihan sebelum keringanan: <b>Rp {{ number_format($ringkasan['tagihan_kotor'], 0, ',', '.') }}</b></p>
        <p>Keringanan: <b>- Rp {{ number_format($ringkasan['potongan'], 0, ',', '.') }}</b></p>
    @endif

    @foreach (['tagihan' => 'Tagihan setahun', 'dibayar' => 'Sudah dibayar', 'sisa' => 'Sisa', 'tunggakan' => 'Tunggakan s.d. bulan ini'] as $kunci => $label)
        <p>{{ $label }}: <b>Rp {{ number_format($ringkasan[$kunci], 0, ',', '.') }}</b></p>
    @endforeach
</body>
</html>