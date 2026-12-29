<?php

namespace Tests\Feature;

use App\Enum\Role;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    /** Reads the real route list, so a new route without a login check fails here. */
    public function test_every_api_route_needs_a_login_unless_listed(): void
    {
        $open = ['api/login', 'api/register', 'api/public/churches/{slug}'];

        foreach (Route::getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/') && ! in_array($route->uri(), $open, true)) {
                $this->assertContains('auth:sanctum', $route->gatherMiddleware(), $route->uri());
            }
        }
    }

    public function test_guests_see_nothing(): void
    {
        foreach (['users', 'members', 'dues', 'dues_payments', 'tithes', 'church'] as $path) {
            $this->getJson("/api/$path")->assertUnauthorized();
        }
    }

    public static function permissions(): array
    {
        return [
            [Role::SECRETARY, 'members', 200], [Role::SECRETARY, 'tithes', 403], [Role::SECRETARY, 'users', 403],
            [Role::TREASURER, 'members', 200], [Role::TREASURER, 'tithes', 200], [Role::TREASURER, 'users', 403],
            [Role::ADMIN, 'members', 200], [Role::ADMIN, 'tithes', 200], [Role::ADMIN, 'users', 200],
        ];
    }

    #[DataProvider('permissions')]
    public function test_each_role_reaches_only_its_own_work(Role $role, string $path, int $status): void
    {
        $this->actingAs(User::factory()->role($role)->create())->getJson("/api/$path")->assertStatus($status);
    }

    public function test_a_church_never_sees_another_churchs_records(): void
    {
        [$mine, $theirs] = User::factory(2)->create();
        $this->actingAs($theirs);
        $member = Member::create(['first_name' => 'Yaw', 'last_name' => 'Osei', 'home_town' => 'Ho', 'place_of_stay' => 'Tema']);

        $this->actingAs($mine);
        $this->getJson('/api/members')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/users/{$theirs->id}")->assertNotFound();
        $this->deleteJson("/api/users/{$theirs->id}")->assertNotFound();
        $this->assertNull(Member::find($member->id));
    }

    public function test_staff_lists_never_contain_passwords(): void
    {
        $user = User::factory()->create();
        $body = $this->actingAs($user)->getJson('/api/users')->assertOk()->assertJsonCount(1, 'data')->getContent();

        $this->assertStringNotContainsString('password', $body);
        $this->assertStringNotContainsString($user->password, $body);
    }

    public function test_an_admin_cannot_lock_themselves_out(): void
    {
        $admin = User::factory()->create();
        $data = [...$admin->only(['first_name', 'last_name', 'email', 'phone_number']), 'first_name' => 'Akosua', 'last_name' => 'Darko'];

        $this->actingAs($admin)->putJson("/api/users/{$admin->id}", [...$data, 'role' => 'secretary'])->assertConflict();
        $this->actingAs($admin)->deleteJson("/api/users/{$admin->id}")->assertConflict();
    }

    public function test_removing_staff_ends_their_access_and_frees_their_email(): void
    {
        $admin = User::factory()->create();
        $details = ['first_name' => 'Esi', 'last_name' => 'Owusu', 'email' => 'esi@example.com', 'phone_number' => '0551234567', 'role' => 'treasurer', 'password' => 'first-password'];
        $id = $this->actingAs($admin)->postJson('/api/users', $details)->assertCreated()->json('data.id');
        $this->assertSame($admin->church_id, User::find($id)->church_id);

        $this->actingAs($admin)->deleteJson("/api/users/$id")->assertOk();
        $this->postJson('/api/login', ['email' => 'esi@example.com', 'password' => 'first-password'])->assertUnprocessable();
        $this->actingAs($admin)->postJson('/api/users', $details)->assertCreated();
    }
}
