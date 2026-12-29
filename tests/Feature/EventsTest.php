<?php

namespace Tests\Feature;

use App\Enum\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventsTest extends TestCase
{
    use RefreshDatabase;

    private const EVENT = ['title' => 'Harvest', 'starts_at' => '2027-01-10T09:00', 'ends_at' => '2027-01-10T12:00', 'is_public' => true];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 12:00');
    }

    public function test_a_secretary_runs_events_and_announcements(): void
    {
        $this->actingAs(User::factory()->role(Role::SECRETARY)->create());

        $id = $this->postJson('/api/events', self::EVENT)->assertCreated()->assertJsonPath('data.starts_at', '2027-01-10T09:00')->json('data.id');
        $this->putJson("/api/events/$id", [...self::EVENT, 'title' => 'Harvest Sunday'])->assertOk()->assertJsonPath('data.title', 'Harvest Sunday');
        $this->deleteJson("/api/events/$id")->assertOk();
        $this->postJson('/api/announcements', ['title' => 'Choir', 'body' => 'Practice moves to Friday.', 'is_public' => false])->assertCreated();
        $this->postJson('/api/events', [...self::EVENT, 'ends_at' => '2027-01-10T08:00'])->assertUnprocessable();
    }

    public function test_visitors_see_only_public_and_coming_events_of_that_church(): void
    {
        $church = User::factory()->create();
        $this->actingAs(User::factory()->create())->postJson('/api/events', [...self::EVENT, 'title' => 'Another church']);

        $this->actingAs($church);
        $this->postJson('/api/events', self::EVENT);
        $this->postJson('/api/events', [...self::EVENT, 'title' => 'Staff only', 'is_public' => false]);
        $this->postJson('/api/events', [...self::EVENT, 'title' => 'Long ago', 'starts_at' => '2026-01-01T09:00']);
        $this->postJson('/api/announcements', ['title' => 'Private', 'body' => 'x', 'is_public' => false]);
        $this->postJson('/api/announcements', ['title' => 'Welcome', 'body' => 'x', 'is_public' => true]);

        $this->app['auth']->forgetGuards();
        $site = $this->getJson("/api/public/churches/{$church->church->slug}")->assertOk();
        $this->assertSame(['Harvest'], array_column($site->json('data.events'), 'title'));
        $this->assertSame(['Welcome'], array_column($site->json('data.announcements'), 'title'));
    }

    public function test_a_treasurer_cannot_change_events(): void
    {
        $this->actingAs(User::factory()->role(Role::TREASURER)->create())->postJson('/api/events', self::EVENT)->assertForbidden();
    }
}
