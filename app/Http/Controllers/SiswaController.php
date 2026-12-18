<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $siswas = Siswa::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('nis', 'like', "%{$q}%")
                        ->orWhere('kelas', 'like', "%{$q}%")
                        ->orWhere('nama_ortu', 'like', "%{$q}%");
                });
            })
            ->orderBy('kelas')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('siswa/Index', [
            'siswas' => $siswas,
            'q' => $q,
            'hasil_import' => session('hasil_import'),
        ]);
    }

    public function store(Request $request)
    {
        Siswa::create($this->validasi($request));

        return back();
    }

    public function update(Request $request, Siswa $siswa)
    {
        $siswa->update($this->validasi($request, $siswa));

        return back();
    }

    public function destroy(Siswa $siswa)
    {
        $siswa->delete();

        return back();
    }

    private function validasi(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('siswas')->ignore($siswa)],
            'nama' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'nama_ortu' => ['required', 'string', 'max:100'],
            'no_wa_ortu' => ['required', 'regex:/^(08|628)[0-9]{7,12}$/'],
            'nominal_spp' => ['required', 'integer', 'min:0'],
        ]);
    }
}
