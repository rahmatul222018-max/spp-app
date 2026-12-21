<?php

use App\Models\Siswa;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $team = $user->currentTeam;

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
});

test('dashboard shows the spp summary data', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->has('jumlahSiswa')
        ->has('totalTagihan')
        ->has('statusSiswa')
        ->has('perBulan', 12),
    );
});

test('dashboard only counts students who are billed this year', function () {
    $tahun = now('Asia/Jakarta')->year;
    $user = User::factory()->create();

    // angkatan tahun ini masih ditagih, angkatan 5 tahun lalu sudah lulus
    foreach ([['2001', $tahun], ['2002', $tahun - 5]] as [$nis, $angkatan]) {
        Siswa::create([
            'nis' => $nis,
            'nama' => "Siswa {$nis}",
            'kelas' => '10 A',
            'angkatan' => $angkatan,
            'nama_ortu' => 'Orang Tua',
            'no_wa_ortu' => '081234567890',
            'nominal_spp' => 100000,
        ]);
    }

    $response = $this
        ->actingAs($user)
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('jumlahSiswa', 1),
    );
});
