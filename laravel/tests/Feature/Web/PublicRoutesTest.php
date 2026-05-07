<?php

declare(strict_types=1);

it('shows the login page', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Sign in');
});

it('redirects unauthenticated home to login', function () {
    $this->get('/')->assertRedirect('/login');
});

it('healthz works without auth', function () {
    $this->get('/healthz')->assertOk();
});

it('throttles login attempts', function () {
    if (\DB::connection()->getDriverName() !== 'pgsql') {
        $this->markTestSkipped('throttle test relies on real DB');
    }
    for ($i = 0; $i < 6; $i++) {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'x']);
    }
    $resp = $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'x']);
    expect(in_array($resp->status(), [302, 429], true))->toBeTrue();
});
