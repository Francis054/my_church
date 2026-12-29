<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTRATION = [
        'church' => [
            'name' => 'Grace Chapel', 'head_pastor' => 'Ama Mensah', 'phone_number' => '0241234567',
            'location' => 'Accra', 'address' => '1 Ring Road',
        ],
        'first_name' => 'Kofi', 'last_name' => 'Boateng', 'email' => 'kofi@example.com',
        'phone_number' => '0201234567', 'password' => 'a-good-password', 'password_confirmation' => 'a-good-password',
    ];

    public function test_registering_creates_a_church_and_its_admin(): void
    {
        $this->postJson('/api/register', self::REGISTRATION)
            ->assertCreated()
            ->assertJsonPath('data.user.role', 'admin')
            ->assertJsonPath('data.church.slug', 'grace-chapel');

        $this->assertTrue(User::first()->church->name === 'Grace Chapel');
    }

    public function test_a_second_church_with_the_same_name_gets_its_own_address(): void
    {
        $this->postJson('/api/register', self::REGISTRATION)->assertCreated();
        $second = [...self::REGISTRATION, 'email' => 'b@example.com', 'phone_number' => '0201234568'];
        $slug = $this->postJson('/api/register', $second)->assertCreated()->json('data.church.slug');

        $this->assertNotSame('grace-chapel', $slug);
        $this->assertStringStartsWith('grace-chapel-', $slug);
    }

    public function test_a_failed_registration_leaves_nothing_behind(): void
    {
        $this->postJson('/api/register', [...self::REGISTRATION, 'password_confirmation' => 'different'])->assertUnprocessable();
        $this->assertDatabaseCount('churches', 0);
    }

    public function test_a_client_without_a_session_gets_a_working_token(): void
    {
        $user = User::factory()->create();
        $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('data.access_token');

        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.user.id', $user->id);
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_the_website_signs_in_with_a_session_and_no_token(): void
    {
        $user = User::factory()->create();
        $this->withHeader('Origin', 'http://localhost:8000');

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->assertJsonMissingPath('data.access_token');
        $this->assertAuthenticatedAs($user, 'web');

        $this->postJson('/api/auth/logout')->assertOk();
        $this->assertGuest('web');
    }

    public function test_wrong_passwords_are_refused_and_then_slowed_down(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
    }

    public function test_changing_a_password_needs_the_current_one(): void
    {
        $user = User::factory()->create();
        $new = ['password' => 'new-password', 'password_confirmation' => 'new-password'];

        $this->actingAs($user)->putJson('/api/auth/password', ['current_password' => 'wrong', ...$new])->assertUnprocessable();
        $this->actingAs($user)->putJson('/api/auth/password', ['current_password' => 'password', ...$new])->assertOk();
        $this->assertTrue(password_verify('new-password', $user->fresh()->password));
    }
}
