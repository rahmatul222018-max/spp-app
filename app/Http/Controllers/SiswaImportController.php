<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SiswaImportController extends Controller
{
    // Unduh contoh file Excel yang bisa diisi
    public function template()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Siswa');

        $sheet->fromArray([
            ['NIS', 'Nama Siswa', 'Kelas', 'Nama Orang Tua', 'No. WA Orang Tua', 'SPP per Bulan (Rp)', 'Angkatan (Tahun Masuk)'],
            ['20240001', 'Contoh Siswa', '12 IPA 1', 'Bapak Contoh', '081234567890', '100000', '2024'],
        ], null, 'A1');

        // kolom NIS dan No. WA dibuat teks supaya angka 0 di depan tidak hilang
        $sheet->getStyle('A2:A1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('E2:E1000')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        $sheet->getStyle('A1:G1')->getFont()->setBold(true);

        foreach (range('A', 'G') as $kolom) {
            $sheet->getColumnDimension($kolom)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'template-import-siswa.xlsx');
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel dulu.',
            'file.mimes' => 'File harus berformat .xlsx, .xls atau .csv.',
        ]);

        $baris = IOFactory::load($request->file('file')->getRealPath())
            ->getActiveSheet()
            ->toArray(null, true, true, false);

        array_shift($baris); // baris pertama = judul kolom

        $berhasil = 0;
        $gagal = [];

        foreach ($baris as $i => $r) {
            $nomorBaris = $i + 2;

            if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // lewati baris kosong
            }

            $wa = preg_replace('/\D/', '', (string) ($r[4] ?? ''));
            if (str_starts_with($wa, '8')) {
                $wa = '0' . $wa; // Excel sering menghapus angka 0 di depan
            }

            $data = [
                'nis' => trim((string) ($r[0] ?? '')),
                'nama' => trim((string) ($r[1] ?? '')),
                'kelas' => trim((string) ($r[2] ?? '')),
                'nama_ortu' => trim((string) ($r[3] ?? '')),
                'no_wa_ortu' => $wa,
                'nominal_spp' => preg_replace('/\D/', '', (string) ($r[5] ?? '')),
                // kolom ke-7 (opsional); kalau kosong, angkatan ditebak dari kelas
                'angkatan' => preg_replace('/\D/', '', (string) ($r[6] ?? '')) ?: Siswa::angkatanDariKelas((string) ($r[2] ?? '')),
            ];

            $cek = Validator::make($data, [
                'nis' => ['required', 'max:30'],
                'nama' => ['required', 'max:100'],
                'kelas' => ['required', 'max:20'],
                'nama_ortu' => ['required', 'max:100'],
                'no_wa_ortu' => ['required', 'regex:/^(08|628)[0-9]{7,12}$/'],
                'nominal_spp' => ['required', 'integer', 'min:0'],
                'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
            ], [
                'no_wa_ortu.regex' => 'No. WA harus diawali 08 atau 628.',
                '*.required' => 'Kolom :attribute kosong.',
            ]);

            if ($cek->fails()) {
                $gagal[] = "Baris {$nomorBaris}: " . $cek->errors()->first();
                continue;
            }

            $data['nominal_spp'] = (int) $data['nominal_spp'];
            $data['angkatan'] = $data['angkatan'] ? (int) $data['angkatan'] : null;

            // NIS yang sudah ada diperbarui, yang belum ada ditambahkan
            Siswa::updateOrCreate(['nis' => $data['nis']], $data);
            $berhasil++;
        }

        return redirect('/siswa')->with('hasil_import', [
            'berhasil' => $berhasil,
            'jumlah_gagal' => count($gagal),
            'gagal' => array_slice($gagal, 0, 10),
        ]);
    }
}
