<?php

// Pendaftaran publik sengaja ditutup: akun hanya dibuat admin lewat Manajemen User.

test('registration screen redirects to login because registration is closed', function () {
    $this->get(route('register'))->assertRedirect('/login');
});

test('new users cannot register publicly', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertForbidden();
    $this->assertGuest();
});
