<?php

namespace App\Http\Controllers;

use App\Models\Keringanan;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class KeringananController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->query('tahun', now('Asia/Jakarta')->year);

        $keringanans = Keringanan::with('siswa')->where('tahun', $tahun)->latest()->get()
            ->map(fn ($k) => [
                ...$k->toArray(),
                'potongan_bulan' => $k->potonganPerBulan($k->siswa->nominal_spp),
            ]);

        return Inertia::render('keringanan/Index', [
            'tahun' => $tahun,
            'keringanans' => $keringanans,
            'siswas' => Siswa::orderBy('kelas')->orderBy('nama')->get(['id', 'nama', 'kelas', 'nominal_spp']),
        ]);
    }

    public function store(Request $request)
    {
        Keringanan::create($this->validasi($request));

        return back();
    }

    public function update(Request $request, Keringanan $keringanan)
    {
        $keringanan->update($this->validasi($request));

        return back();
    }

    public function destroy(Keringanan $keringanan)
    {
        $keringanan->delete();

        return back();
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswas,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'kategori' => ['required', 'in:beasiswa_pemerintah,prestasi,tidak_mampu,lainnya'],
            'nama' => ['required', 'string', 'max:100'],
            'sumber' => ['required', 'in:pemerintah,sekolah'],
            'tipe' => ['required', 'in:persen,nominal'],
            'nilai' => ['required', 'integer', 'min:1'],
            'desil' => ['nullable', 'required_if:kategori,tidak_mampu', 'integer', 'between:1,10'],
            'keterangan' => ['nullable', 'string', 'max:150'],
        ]);

        $siswa = Siswa::findOrFail($data['siswa_id']);

        if ($data['tipe'] === 'persen' && $data['nilai'] > 100) {
            throw ValidationException::withMessages(['nilai' => 'Persen maksimal 100.']);
        }

        if ($data['tipe'] === 'nominal' && $data['nilai'] > $siswa->nominal_spp) {
            throw ValidationException::withMessages(['nilai' => 'Nominal melebihi SPP per bulan siswa.']);
        }

        if ($data['kategori'] !== 'tidak_mampu') {
            $data['desil'] = null;
        }

        return $data;
    }
}
