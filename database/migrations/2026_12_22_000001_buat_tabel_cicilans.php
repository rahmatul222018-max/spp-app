<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cicilans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('jumlah_termin');
            $table->unsignedBigInteger('total');        // sisa tagihan saat rencana dibuat
            $table->unsignedBigInteger('dibayar_awal'); // total sudah dibayar saat rencana dibuat
            $table->date('mulai');                      // jatuh tempo termin pertama
            $table->string('catatan', 150)->nullable();
            $table->timestamps();

            $table->unique(['siswa_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cicilans');
    }
};
