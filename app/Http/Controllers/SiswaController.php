<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SiswaController extends Controller
{
    public function index()
    {
        return Inertia::render('siswa/Index', [
            'siswas' => Siswa::orderBy('kelas')->orderBy('nama')->get(),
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