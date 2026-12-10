<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/password/reset')->assertOk();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'home' => ['get', '/home'],
            'upload' => ['post', '/upload'],
            'process' => ['post', '/process'],
            'generate' => ['post', '/generate'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guests_are_sent_to_the_login_page(string $method, string $uri): void
    {
        $this->{$method}($uri)->assertRedirect('/login');
    }

    public function test_a_visitor_can_register_and_reach_the_upload_page(): void
    {
        $this->post('/register', [
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
        ])->assertRedirect('/home');

        $this->assertAuthenticated();
        $this->get('/home')->assertOk()->assertSee('Select MySQL dump file');
    }

    public function test_a_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/home');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();
    }
}
