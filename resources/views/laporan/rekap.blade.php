<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #111; }
        h2 { text-align: center; margin: 0 0 2px 0; font-size: 14px; color: #1a4d00; }
        .sub { text-align: center; margin: 0 0 8px 0; color: #4b6b3a; }
        table { width: 100%; border-collapse: collapse; }
        .data th, .data td { border: 1px solid #555; padding: 5px; text-align: left; }
        .data th { background: #d4f7b0; color: #1a4d00; }
        .kanan { text-align: right !important; }
        .tengah { text-align: center !important; }
        .total th { background: #b9e29c; }
        .ttd td { border: none; text-align: center; vertical-align: top; }
        .cap { font-size: 10px; color: #555; }
    </style>
</head>
<body>
    @include('laporan._kop')

    @php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

    <h2>REKAPITULASI PEMBAYARAN SPP TAHUN {{ $tahun }}</h2>
    <p class="sub">Kelas: <b>{{ $kelas ?: 'Semua' }}</b> &nbsp;|&nbsp; Status: <b>{{ $status ?: 'Semua' }}</b></p>

    <table class="data">
        <tr>
            <th class="tengah" style="width:28px;">No</th>
            <th>NIS</th>
            <th>Nama</th>
            <th>Kelas</th>
            <th class="kanan">Tagihan</th>
            <th class="kanan">Dibayar</th>
            <th class="kanan">Sisa</th>
            <th class="kanan">Tunggakan</th>
            <th class="tengah">Status</th>
        </tr>
        @forelse ($baris as $b)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $b['nis'] }}</td>
                <td>{{ $b['nama'] }}</td>
                <td>{{ $b['kelas'] }}</td>
                <td class="kanan">{{ $rp($b['tagihan']) }}</td>
                <td class="kanan">{{ $rp($b['dibayar']) }}</td>
                <td class="kanan">{{ $rp($b['sisa']) }}</td>
                <td class="kanan">{{ $rp($b['tunggakan']) }}</td>
                <td class="tengah"><b style="color: {{ $b['status'] === 'Lunas' ? '#1a7a2e' : ($b['status'] === 'Menunggak' ? '#c0222b' : '#b7791f') }};">{{ $b['status'] }}</b></td>
            </tr>
        @empty
            <tr><td colspan="9" class="tengah">Tidak ada data.</td></tr>
        @endforelse
        <tr class="total">
            <th colspan="4">TOTAL</th>
            <th class="kanan">{{ $rp($total['tagihan']) }}</th>
            <th class="kanan">{{ $rp($total['dibayar']) }}</th>
            <th class="kanan">{{ $rp($total['sisa']) }}</th>
            <th class="kanan">{{ $rp($total['tunggakan']) }}</th>
            <th></th>
        </tr>
    </table>

    <p class="cap">Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>

    <table class="ttd" style="margin-top:8px;">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br>( ................................ )</td>
            <td>Batusangkar, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>
                Petugas Keuangan<br><br><br><br>
                ( {{ $pencetak ?: '................................' }} )</td>
        </tr>
    </table>
</body>
</html>
