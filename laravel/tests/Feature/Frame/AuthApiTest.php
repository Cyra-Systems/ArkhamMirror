<?php

declare(strict_types=1);

beforeEach(function () {
    // Auth flow requires the users table; skip when running against sqlite-in-memory
    // (the per-shard schema migrations are Postgres-specific). Real auth coverage
    // runs in CI under Postgres.
    if (\DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('auth tests require pgsql');
    }
});

it('requires email + password fields', function () {
    $this->postJson('/api/auth/login', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['email', 'password']);
});

it('rejects login with invalid credentials', function () {
    $this->postJson('/api/auth/login', [
        'email' => 'noone@example.com',
        'password' => 'bogus',
    ])->assertStatus(422);
});

it('me endpoint requires auth', function () {
    $this->getJson('/api/auth/me')->assertStatus(401);
});
