<?php

use App\Models\Siswa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswas', function (Blueprint $table) {
            $table->unsignedSmallInteger('angkatan')->nullable()->after('kelas');
        });

        // isi angkatan siswa yang sudah ada berdasarkan kelasnya
        DB::table('siswas')->orderBy('id')->each(function ($s) {
            $angkatan = Siswa::angkatanDariKelas($s->kelas);

            if ($angkatan) {
                DB::table('siswas')->where('id', $s->id)->update(['angkatan' => $angkatan]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('siswas', function (Blueprint $table) {
            $table->dropColumn('angkatan');
        });
    }
};
