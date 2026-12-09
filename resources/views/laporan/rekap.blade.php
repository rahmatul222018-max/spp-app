<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        th { background: #d4f7b0; color: #1a4d00; }
        h2 { text-align: center; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #333; padding: 5px; text-align: left; }
        .ttd td { border: none; text-align: center; padding-top: 14px; }
    </style>
</head>
<body>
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

    @php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

    <h2>REKAPITULASI PEMBAYARAN SPP {{ $tahun }}</h2>
    <p style="text-align:center">
        Kelas: {{ $kelas ?: 'Semua' }} | Status: {{ $status ?: 'Semua' }}
    </p>

    <table>
        <tr>
            <th>No</th><th>NIS</th><th>Nama</th><th>Kelas</th>
            <th>Tagihan</th><th>Dibayar</th><th>Sisa</th><th>Tunggakan</th><th>Status</th>
        </tr>
        @forelse ($baris as $b)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $b['nis'] }}</td>
                <td>{{ $b['nama'] }}</td>
                <td>{{ $b['kelas'] }}</td>
                <td>{{ $rp($b['tagihan']) }}</td>
                <td>{{ $rp($b['dibayar']) }}</td>
                <td>{{ $rp($b['sisa']) }}</td>
                <td>{{ $rp($b['tunggakan']) }}</td>
                <td>{{ $b['status'] }}</td>
            </tr>
        @empty
            <tr><td colspan="9">Tidak ada data.</td></tr>
        @endforelse
        <tr>
            <th colspan="4">TOTAL</th>
            <th>{{ $rp($total['tagihan']) }}</th>
            <th>{{ $rp($total['dibayar']) }}</th>
            <th>{{ $rp($total['sisa']) }}</th>
            <th>{{ $rp($total['tunggakan']) }}</th>
            <th></th>
        </tr>
    </table>

    <p>Dicetak: {{ now('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br>( ................................ )</td>
            <td>Petugas Keuangan<br><br><br><br><br>( ................................ )</td>
        </tr>
    </table>
</body>
</html>