<?php

namespace App\Http\Controllers;

use App\Models\Cicilan;
use App\Models\Keringanan;
use App\Models\Pembayaran;
use App\Models\Siswa;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $angkatan = $request->query('angkatan');

        $siswas = Siswa::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('nis', 'like', "%{$q}%")
                        ->orWhere('kelas', 'like', "%{$q}%")
                        ->orWhere('nama_ortu', 'like', "%{$q}%");
                });
            })
            ->when($angkatan, fn ($query) => $query->where('angkatan', (int) $angkatan))
            ->orderByDesc('angkatan')
            ->orderBy('kelas')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('siswa/Index', [
            'siswas' => $siswas,
            'q' => $q,
            'angkatan' => $angkatan ? (int) $angkatan : null,
            'daftarAngkatan' => Siswa::whereNotNull('angkatan')->distinct()->orderByDesc('angkatan')->pluck('angkatan'),
            'ringkasan' => $this->ringkasanTile(),
            'hasil_import' => session('hasil_import'),
            'hasil_hapus' => session('hasil_hapus'),
        ]);
    }

    // Unduh daftar siswa sebagai PDF (mengikuti pencarian & filter angkatan yang sedang aktif)
    public function pdf(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $angkatan = $request->query('angkatan');

        $siswas = Siswa::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nama', 'like', "%{$q}%")
                        ->orWhere('nis', 'like', "%{$q}%")
                        ->orWhere('kelas', 'like', "%{$q}%")
                        ->orWhere('nama_ortu', 'like', "%{$q}%");
                });
            })
            ->when($angkatan, fn ($query) => $query->where('angkatan', (int) $angkatan))
            ->orderByDesc('angkatan')->orderBy('kelas')->orderBy('nama')
            ->get();

        return Pdf::loadView('siswa.daftar', [
            'siswas' => $siswas,
            'q' => $q,
            'angkatan' => $angkatan ? (int) $angkatan : null,
            'pencetak' => $request->user()?->name,
        ])->setPaper('a4', 'landscape')->stream('Daftar-Siswa.pdf');
    }

    // Angka untuk petak warna di atas halaman Data Siswa
    private function ringkasanTile(): array
    {
        $tahun = now('Asia/Jakarta')->year;

        return [
            'tahun' => $tahun,
            'total' => Siswa::count(),
            'ditagih' => Siswa::aktifPada($tahun)->count(),
            'baru' => Siswa::where('angkatan', $tahun)->count(),
            'spp' => (int) Siswa::aktifPada($tahun)->sum('nominal_spp'),
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['angkatan'] ??= Siswa::angkatanDariKelas($data['kelas']);

        Siswa::create($data);

        return back();
    }

    public function update(Request $request, Siswa $siswa)
    {
        $data = $this->validasi($request, $siswa);
        $data['angkatan'] ??= Siswa::angkatanDariKelas($data['kelas']);

        $siswa->update($data);

        return back();
    }

    public function destroy(Siswa $siswa)
    {
        $this->hapusSiswa(Siswa::whereKey($siswa->id));

        return back();
    }

    // Hapus siswa yang dipilih (bisa dari beberapa halaman)
    public function hapusTerpilih(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:2000'],
            'ids.*' => ['integer'],
        ]);

        $jumlah = $this->hapusSiswa(Siswa::whereIn('id', $data['ids']));

        return back()->with('hasil_hapus', "{$jumlah} siswa dihapus, beserta riwayat pembayaran dan keringanannya.");
    }

    // Hapus seluruh data siswa (wajib mengetik kata konfirmasi)
    public function hapusSemua(Request $request)
    {
        $request->validate(
            ['konfirmasi' => ['required', 'in:HAPUS SEMUA']],
            ['konfirmasi.in' => 'Ketik HAPUS SEMUA dengan benar untuk melanjutkan.'],
        );

        $jumlah = $this->hapusSiswa(Siswa::query());

        return back()->with('hasil_hapus', "Seluruh data siswa dihapus ({$jumlah} siswa), beserta riwayat pembayaran dan keringanannya.");
    }

    // Menghapus siswa sekaligus data turunannya, dalam satu transaksi
    private function hapusSiswa($query): int
    {
        return DB::transaction(function () use ($query) {
            $jumlah = 0;

            foreach ((clone $query)->pluck('id')->chunk(500) as $ids) {
                Pembayaran::whereIn('siswa_id', $ids)->delete();
                Keringanan::whereIn('siswa_id', $ids)->delete();
                Cicilan::whereIn('siswa_id', $ids)->delete();
                $jumlah += Siswa::whereIn('id', $ids)->delete();
            }

            return $jumlah;
        });
    }

    private function validasi(Request $request, ?Siswa $siswa = null): array
    {
        return $request->validate([
            'nis' => ['required', 'string', 'max:30', Rule::unique('siswas')->ignore($siswa)],
            'nama' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
            'nama_ortu' => ['required', 'string', 'max:100'],
            'no_wa_ortu' => ['required', 'regex:/^(08|628)[0-9]{7,12}$/'],
            'nominal_spp' => ['required', 'integer', 'min:0'],
        ]);
    }
}
