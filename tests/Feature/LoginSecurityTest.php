<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'name' => 'Editor Login',
            'email' => 'login-editor@kronika.test',
            'password' => 'password',
            'role' => 'editor',
            'account_type' => 'internal',
            'is_active' => true,
        ]);
    }

    public function test_login_is_a_dedicated_page_without_modal(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke panel')
            ->assertSee('Maksimal 5 percobaan', false)
            ->assertDontSee('modal-overlay-public');

        // Halaman login hanya dapat diakses lewat tautan langsung, bukan tombol di header publik.
        $this->get(route('home'))->assertOk()
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('login-button', false);
    }

    public function test_failed_attempts_report_remaining_count_and_cooldown(): void
    {
        config()->set('login.max_attempts', 2);
        config()->set('login.cooldown_minutes', 1);
        $user = $this->makeUser();

        $first = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah',
        ]);
        $first->assertRedirect(route('login'))->assertSessionHas('login_remaining', 1);
        $first->assertSessionHasErrors('email');

        $second = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah',
        ]);
        $second->assertRedirect(route('login'))->assertSessionHas('login_remaining', 0);
        $second->assertSessionHas('login_wait', fn ($seconds) => $seconds > 0);

        $third = $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);
        $third->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertStringContainsString('Coba lagi dalam', (string) session('errors')->first('email'));
        $this->assertTrue(ActivityLog::where('action', 'login_locked')->exists());
    }

    public function test_ip_wide_limit_blocks_many_emails_from_one_ip(): void
    {
        config()->set('login.ip_max_attempts', 2);
        config()->set('login.ip_cooldown_minutes', 1);

        foreach (['satu@kronika.test', 'dua@kronika.test'] as $email) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => $email,
                'password' => 'salah',
            ])->assertSessionHasErrors('email');
        }

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'tiga@kronika.test',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Coba lagi dalam', (string) session('errors')->first('email'));
    }

    public function test_successful_login_clears_failed_attempt_counter(): void
    {
        config()->set('login.max_attempts', 3);
        $user = $this->makeUser();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertSessionHas('login_remaining', 2);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->post(route('logout'));
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'salah',
        ])->assertSessionHas('login_remaining', 2);
    }
}
