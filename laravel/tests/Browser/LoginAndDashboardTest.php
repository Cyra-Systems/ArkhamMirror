<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LoginAndDashboardTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Login → home → ACH list happy path. Runs only against the full Postgres
     * stack (CI services); skip silently otherwise so local Pest stays green.
     */
    public function test_login_and_navigate(): void
    {
        if (\DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Dusk tests require pgsql + ChromeDriver');
        }

        $user = User::factory()->create([
            'email' => 'dusk@shattered.local',
            'password' => Hash::make('shattered-test'),
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')
                ->assertSee('Sign in')
                ->type('email', $user->email)
                ->type('password', 'shattered-test')
                ->press('Sign in')
                ->assertPathIs('/')
                ->assertSee('Shards loaded')
                ->visit('/ach')
                ->assertSee('Analysis of Competing Hypotheses')
                ->visit('/dashboard/health')
                ->assertSee('Health')
                ->visit('/api/health')
                ->assertSee('frame_version');
        });
    }
}
