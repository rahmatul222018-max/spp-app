<?php

namespace App\Models;

use App\Support\JadwalCicilan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cicilan extends Model
{
    protected $fillable = [
        'siswa_id', 'user_id', 'tahun', 'jumlah_termin', 'total', 'dibayar_awal', 'mulai', 'catatan',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'jumlah_termin' => 'integer',
        'total' => 'integer',
        'dibayar_awal' => 'integer',
        'mulai' => 'date:Y-m-d',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Berapa yang sudah dibayar sejak rencana dibuat (tidak lebih dari total rencana)
    public function terbayar(int $dibayarSekarang): int
    {
        return max(0, min($this->total, $dibayarSekarang - $this->dibayar_awal));
    }

    /** @return list<array{ke:int, jatuh_tempo:string, nominal:int, kumulatif:int, status:string}> */
    public function jadwal(int $dibayarSekarang): array
    {
        return JadwalCicilan::jadwal(
            $this->total,
            $this->jumlah_termin,
            $this->mulai->toDateString(),
            $this->terbayar($dibayarSekarang),
        );
    }

    public function tunggakan(int $dibayarSekarang): int
    {
        return JadwalCicilan::tunggakan($this->jadwal($dibayarSekarang), $this->terbayar($dibayarSekarang));
    }
}
