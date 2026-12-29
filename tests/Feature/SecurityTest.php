<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_odd_input_never_causes_a_server_error(): void
    {
        $this->postJson('/api/login', ['email' => ['a'], 'password' => ['b' => 1]])->assertUnprocessable();

        $this->actingAs(User::factory()->create());
        $this->getJson('/api/members/abc')->assertNotFound();
        $this->getJson('/api/members/99999999999999999999')->assertNotFound();
    }

    public function test_an_unknown_email_costs_as_much_work_as_a_wrong_password(): void
    {
        Hash::shouldReceive('make')->andReturn('spare-hash');
        Hash::shouldReceive('check')->once()->with('whatever', 'spare-hash')->andReturnFalse();
        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'whatever'])->assertUnprocessable();
    }

    public function test_short_and_overlong_passwords_are_refused(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['password', str_repeat('a', 73)] as $new) {
            $this->putJson('/api/auth/password', ['current_password' => 'password', 'password' => $new, 'password_confirmation' => $new])
                ->assertJsonValidationErrorFor('password', 'error');
        }
    }

    public function test_other_websites_cannot_read_the_api(): void
    {
        $this->getJson('/api/members', ['Origin' => 'https://evil.example'])->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_changes_and_failed_sign_ins_are_logged_without_passwords(): void
    {
        $lines = [];
        Log::shouldReceive('channel')->with('security')->andReturnSelf();
        Log::shouldReceive('log')->andReturnUsing(function (...$line) use (&$lines) {
            $lines[] = $line;
        });

        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'secret-guess']);
        $user = User::factory()->create();
        $this->actingAs($user);
        $member = Member::factory()->create();
        $this->postJson('/api/tithes', ['member_id' => $member->id, 'amount_paid' => '5', 'paid_on' => '2026-01-01'])->assertCreated();
        $this->getJson('/api/members')->assertOk();

        $this->assertCount(2, $lines);
        $this->assertSame(['warning', 'POST /api/login'], array_slice($lines[0], 0, 2));
        $this->assertSame('nobody@example.com', $lines[0][2]['email']);
        $this->assertSame([$user->id, '5'], [$lines[1][2]['user'], $lines[1][2]['details']['amount_paid']]);
        $this->assertStringNotContainsString('secret-guess', json_encode($lines));
    }
}
