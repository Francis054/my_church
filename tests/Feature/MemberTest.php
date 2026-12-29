<?php

namespace Tests\Feature;

use App\Enum\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_secretary_adds_edits_and_removes_a_member(): void
    {
        $this->actingAs(User::factory()->role(Role::SECRETARY)->create());
        $member = ['first_name' => 'Ama', 'last_name' => 'Asante', 'phone_number' => '0241234567', 'home_town' => 'Ho', 'place_of_stay' => 'Tema'];

        $id = $this->postJson('/api/members', $member)->assertCreated()->assertJsonPath('data.full_name', 'Ama Asante')->json('data.id');
        $this->putJson("/api/members/$id", [...$member, 'middle_name' => null, 'place_of_stay' => 'Accra'])->assertOk()->assertJsonPath('data.place_of_stay', 'Accra');
        $this->deleteJson("/api/members/$id")->assertOk();
        $this->getJson("/api/members/$id")->assertNotFound()->assertExactJson(['error' => 'Not found.']);
    }

    public function test_a_treasurer_can_look_but_not_change(): void
    {
        $this->actingAs(User::factory()->role(Role::TREASURER)->create());
        $this->getJson('/api/members')->assertOk();
        $this->postJson('/api/members', [])->assertForbidden();
    }
}
