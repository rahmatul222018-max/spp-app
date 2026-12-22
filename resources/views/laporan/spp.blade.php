<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #111; }
        h2 { text-align: center; margin: 0 0 2px 0; font-size: 15px; color: #1a4d00; }
        .sub { text-align: center; margin: 0 0 12px 0; color: #4b6b3a; }
        table { width: 100%; border-collapse: collapse; }
        .data th, .data td { border: 1px solid #555; padding: 6px; text-align: left; }
        .data th { background: #d4f7b0; color: #1a4d00; }
        .kanan { text-align: right !important; }
        .tengah { text-align: center !important; }
        .identitas td { border: none; padding: 2px 0; }
        .ringkas td { border: 1px solid #b9e29c; padding: 6px 8px; }
        .ringkas .label { background: #f0fff0; width: 55%; }
        .ttd td { border: none; text-align: center; vertical-align: top; }
        .cap { font-size: 10px; color: #555; }
    </style>
</head>
<body>
    @include('laporan._kop')

    @php
        $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
        $status = $ringkasan['sisa'] <= 0 ? 'LUNAS' : ($ringkasan['tunggakan'] > 0 ? 'MENUNGGAK' : 'MENCICIL');
        $warna = $ringkasan['sisa'] <= 0 ? '#1a7a2e' : ($ringkasan['tunggakan'] > 0 ? '#c0222b' : '#b7791f');
    @endphp

    <h2>LAPORAN PEMBAYARAN SPP TAHUN {{ $tahun }}</h2>
    <p class="sub">Status:
        <b style="color: {{ $warna }};">{{ $status }}</b>
    </p>

    <table class="identitas" style="margin-bottom:10px;">
        <tr><td style="width:110px;">Nama Siswa</td><td>: <b>{{ $siswa->nama }}</b></td></tr>
        <tr><td>NIS</td><td>: {{ $siswa->nis }}</td></tr>
        <tr><td>Kelas</td><td>: {{ $siswa->kelas }}</td></tr>
        <tr><td>Orang Tua / Wali</td><td>: {{ $siswa->nama_ortu }}</td></tr>
    </table>

    <b>Riwayat Pembayaran</b>
    <table class="data" style="margin:6px 0 14px 0;">
        <tr>
            <th class="tengah" style="width:30px;">No</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th class="kanan">Jumlah</th>
            <th>Keterangan</th>
            <th>Dicatat oleh</th>
        </tr>
        @forelse ($pembayarans as $p)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ \Carbon\Carbon::parse($p->tanggal_bayar)->format('d/m/Y') }}</td>
                <td>{{ $p->created_at ? $p->created_at->timezone('Asia/Jakarta')->format('H:i') : '-' }}</td>
                <td class="kanan">{{ $rp($p->jumlah) }}</td>
                <td>{{ $p->keterangan ?: '-' }}</td>
                <td>{{ $p->user?->name ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="tengah">Belum ada pembayaran pada tahun {{ $tahun }}.</td></tr>
        @endforelse
    </table>

    <b>Ringkasan Tagihan</b>
    <table class="ringkas" style="margin-top:6px;">
        @if ($ringkasan['potongan'] > 0)
            <tr><td class="label">Tagihan sebelum keringanan</td><td class="kanan">{{ $rp($ringkasan['tagihan_kotor']) }}</td></tr>
            <tr><td class="label">Keringanan</td><td class="kanan">- {{ $rp($ringkasan['potongan']) }}</td></tr>
        @endif
        <tr><td class="label">Tagihan setahun</td><td class="kanan">{{ $rp($ringkasan['tagihan']) }}</td></tr>
        <tr><td class="label">Sudah dibayar</td><td class="kanan">{{ $rp($ringkasan['dibayar']) }}</td></tr>
        <tr><td class="label"><b>Sisa tagihan</b></td><td class="kanan"><b>{{ $rp($ringkasan['sisa']) }}</b></td></tr>
        <tr><td class="label">Tunggakan s.d. bulan ini</td><td class="kanan" style="color: {{ $ringkasan['tunggakan'] > 0 ? '#c0222b' : '#111' }};">{{ $rp($ringkasan['tunggakan']) }}</td></tr>
    </table>

    <table class="ttd" style="margin-top:26px;">
        <tr>
            <td style="width:55%;"></td>
            <td>
                Batusangkar, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>
                Bagian Keuangan<br><br><br><br>
                ( {{ $pencetak ?: '................................' }} )
            </td>
        </tr>
    </table>

    <p class="cap">Dokumen ini dicetak otomatis oleh Sistem Notifikasi Pembayaran SPP pada
        {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.</p>
</body>
</html>
