<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class SsoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.workspace_domain' => 'tazkia.ac.id', 'services.google.client_id' => 'uji-client-id']);
    }

    private function google(string $email, bool $verified = true): void
    {
        $googleUser = new SocialiteUser;
        $googleUser->email = $email;
        $googleUser->user = ['email_verified' => $verified];

        Socialite::shouldReceive('driver->with')->andReturnSelf();
        Socialite::shouldReceive('driver->user')->andReturn($googleUser);
    }

    public function test_pengguna_tamu_diarahkan_ke_google(): void
    {
        $this->get(route('sso.google.redirect'))->assertRedirect();
    }

    public function test_pengguna_yang_sudah_login_tidak_bisa_akses_redirect_sso(): void
    {
        $user = User::factory()->create(['is_aktif' => true]);

        $this->actingAs($user)->get(route('sso.google.redirect'))->assertRedirect(route('dashboard'));
    }

    public function test_login_google_berhasil_untuk_akun_terdaftar_dan_aktif(): void
    {
        $user = User::factory()->create(['email' => 'dosen@tazkia.ac.id', 'is_aktif' => true]);
        $this->google('dosen@tazkia.ac.id');

        $this->get(route('sso.google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_google_ditolak_untuk_domain_di_luar_kampus(): void
    {
        User::factory()->create(['email' => 'orang@gmail.com', 'is_aktif' => true]);
        $this->google('orang@gmail.com');

        $this->get(route('sso.google.callback'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_google_ditolak_bila_akun_belum_terdaftar(): void
    {
        $this->google('belum-ada@tazkia.ac.id');

        $response = $this->get(route('sso.google.callback'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_google_ditolak_untuk_akun_nonaktif(): void
    {
        User::factory()->create(['email' => 'nonaktif@tazkia.ac.id', 'is_aktif' => false]);
        $this->google('nonaktif@tazkia.ac.id');

        $this->get(route('sso.google.callback'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_google_ditolak_bila_email_belum_terverifikasi(): void
    {
        User::factory()->create(['email' => 'siapa@tazkia.ac.id', 'is_aktif' => true]);
        $this->google('siapa@tazkia.ac.id', verified: false);

        $this->get(route('sso.google.callback'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
