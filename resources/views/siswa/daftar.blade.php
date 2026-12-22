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
        .ttd td { border: none; text-align: center; vertical-align: top; }
        .cap { font-size: 10px; color: #555; }
    </style>
</head>
<body>
    @include('laporan._kop')

    @php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

    <h2>DAFTAR SISWA</h2>
    <p class="sub">
        Angkatan: <b>{{ $angkatan ?: 'Semua' }}</b>
        @if ($q !== '') &nbsp;|&nbsp; Pencarian: <b>{{ $q }}</b> @endif
        &nbsp;|&nbsp; Jumlah: <b>{{ $siswas->count() }} siswa</b>
    </p>

    <table class="data">
        <tr>
            <th class="tengah" style="width:28px;">No</th>
            <th>NIS</th>
            <th>Nama Siswa</th>
            <th>Kelas</th>
            <th class="tengah">Angkatan</th>
            <th>Nama Orang Tua</th>
            <th>No. WA Orang Tua</th>
            <th class="kanan">SPP / Bulan</th>
        </tr>
        @forelse ($siswas as $s)
            <tr>
                <td class="tengah">{{ $loop->iteration }}</td>
                <td>{{ $s->nis }}</td>
                <td>{{ $s->nama }}</td>
                <td>{{ $s->kelas }}</td>
                <td class="tengah">{{ $s->angkatan ?? '-' }}</td>
                <td>{{ $s->nama_ortu }}</td>
                <td>{{ $s->no_wa_ortu }}</td>
                <td class="kanan">{{ $rp($s->nominal_spp) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="tengah">Tidak ada data.</td></tr>
        @endforelse
    </table>

    <p class="cap">Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB{{ $pencetak ? ' oleh '.$pencetak : '' }}</p>

    <table class="ttd" style="margin-top:8px;">
        <tr>
            <td>Mengetahui,<br>Kepala Sekolah<br><br><br><br>( ................................ )</td>
            <td>Batusangkar, {{ now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y') }}<br>
                Admin<br><br><br><br>
                ( {{ $pencetak ?: '................................' }} )</td>
        </tr>
    </table>
</body>
</html>
