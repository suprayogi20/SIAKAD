<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(array $atribut = []): User
    {
        return User::factory()->create(array_merge([
            'username' => '24612010001',
            'email' => 'siti@kampus.ac.id',
            'password' => 'rahasia123',
            'is_aktif' => true,
        ], $atribut));
    }

    public function test_login_dengan_username_nim(): void
    {
        $this->buatUser();

        $response = $this->post('/login', [
            'login' => '24612010001',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_dengan_email(): void
    {
        $this->buatUser();

        $response = $this->post('/login', [
            'login' => 'siti@kampus.ac.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->buatUser(['is_aktif' => false]);

        $this->post('/login', [
            'login' => '24612010001',
            'password' => 'rahasia123',
        ]);

        $this->assertGuest();
    }

    public function test_password_salah_ditolak(): void
    {
        $this->buatUser();

        $this->post('/login', [
            'login' => '24612010001',
            'password' => 'salah',
        ]);

        $this->assertGuest();
    }
}
