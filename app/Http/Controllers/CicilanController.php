<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CicilanController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);

        $rencana = Cicilan::with(['siswa:id,nis,nama,kelas', 'user:id,name'])
            ->where('tahun', $tahun)
            ->latest()
            ->get();

        $daftar = $rencana->map(function (Cicilan $c) {
            $dibayar = (int) $c->siswa->pembayarans()->where('tahun', $c->tahun)->sum('jumlah');
            $jadwal = $c->jadwal($dibayar);
            $terbayar = $c->terbayar($dibayar);
            $terlambat = collect($jadwal)->contains('status', 'Terlambat');

            return [
                'id' => $c->id,
                'siswa' => $c->siswa->only(['id', 'nis', 'nama', 'kelas']),
                'jumlah_termin' => $c->jumlah_termin,
                'total' => $c->total,
                'terbayar' => $terbayar,
                'sisa' => $c->total - $terbayar,
                'mulai' => $c->mulai->toDateString(),
                'catatan' => $c->catatan,
                'dicatat_oleh' => $c->user?->name,
                'jadwal' => $jadwal,
                'status' => $terbayar >= $c->total ? 'Selesai' : ($terlambat ? 'Terlambat' : 'Berjalan'),
            ];
        })->values();

        // Siswa yang boleh dibuatkan rencana: masih ditagih tahun ini, masih punya sisa, belum punya rencana
        $sudahAda = $rencana->pluck('siswa_id')->all();
        $calon = Siswa::aktifPada($tahun)
            ->whereNotIn('id', $sudahAda)
            ->orderByDesc('angkatan')->orderBy('kelas')->orderBy('nama')
            ->get()
            ->map(fn (Siswa $s) => [
                'id' => $s->id,
                'nis' => $s->nis,
                'nama' => $s->nama,
                'kelas' => $s->kelas,
                'angkatan' => $s->angkatan,
                'sisa' => $s->ringkasanSpp($tahun)['sisa'],
            ])
            ->filter(fn ($s) => $s['sisa'] > 0)
            ->values();

        return Inertia::render('cicilan/Index', [
            'tahun' => $tahun,
            'rencana' => $daftar,
            'calon' => $calon,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswas,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'jumlah_termin' => ['required', 'integer', 'between:2,12'],
            'mulai' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:150'],
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);
        $tahun = (int) $data['tahun'];

        if (! $siswa->aktifPadaTahun($tahun)) {
            throw ValidationException::withMessages([
                'siswa_id' => "{$siswa->nama} tidak ditagih SPP pada tahun {$tahun}.",
            ]);
        }

        if (Cicilan::where('siswa_id', $siswa->id)->where('tahun', $tahun)->exists()) {
            throw ValidationException::withMessages([
                'siswa_id' => "{$siswa->nama} sudah punya rencana cicilan tahun {$tahun}. Hapus dulu rencana lama jika ingin membuat ulang.",
            ]);
        }

        $ringkasan = $siswa->ringkasanSpp($tahun);

        if ($ringkasan['sisa'] <= 0) {
            throw ValidationException::withMessages(['siswa_id' => "SPP {$siswa->nama} sudah lunas."]);
        }

        Cicilan::create([
            'siswa_id' => $siswa->id,
            'user_id' => $request->user()->id,
            'tahun' => $tahun,
            'jumlah_termin' => $data['jumlah_termin'],
            'total' => $ringkasan['sisa'],
            'dibayar_awal' => $ringkasan['dibayar'],
            'mulai' => $data['mulai'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back();
    }

    public function destroy(Cicilan $cicilan)
    {
        $cicilan->delete();

        return back();
    }
}
