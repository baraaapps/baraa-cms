<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_login_page_loads(): void
    {
        $this->get('/login')->assertOk()->assertSee('تسجيل الدخول');
    }

    public function test_register_page_loads(): void
    {
        $this->get('/register')->assertOk()->assertSee('إنشاء حساب');
    }

    public function test_login_with_valid_credentials_redirects_to_admin(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->get('/admin')->assertOk()->assertSee('لوحة التحكم');
    }

    public function test_login_with_invalid_credentials_fails(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_register_creates_author_and_logs_in(): void
    {
        $response = $this->post('/register', [
            'name' => 'كاتب جديد',
            'email' => 'writer@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'writer@example.com', 'role' => 'author']);
    }

    public function test_register_validation_requires_password_confirmation(): void
    {
        $response = $this->post('/register', [
            'name' => 'كاتب جديد',
            'email' => 'writer@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_logout_redirects_to_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_api_docs_page_is_public(): void
    {
        $this->get('/api-docs')->assertOk()->assertSee('توثيق API')->assertSee('/api/v1/posts');
    }

    public function test_admin_dashboard_shows_kpis_when_logged_in(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('إجمالي المحتوى')
            ->assertSee('تعليقات بانتظار الاعتماد');
    }
}
