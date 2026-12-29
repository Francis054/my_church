<?php

namespace Tests\Feature;

use App\Enum\Role;
use App\Models\Dues;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GivingTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Dues $dues;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(Role::TREASURER)->create());
        $this->member = Member::factory()->create();
        $this->dues = Dues::create(['amount' => 100, 'year' => 2026]);
    }

    private function pay(string $amount, array $changes = [])
    {
        return $this->postJson('/api/dues_payments', [
            'member_id' => $this->member->id, 'dues_id' => $this->dues->id, 'amount_paid' => $amount, 'paid_on' => '2026-03-01', ...$changes,
        ]);
    }

    public function test_the_server_works_out_the_balance(): void
    {
        $this->pay('30.10', ['balance' => 0])->assertCreated()->assertJsonPath('data.balance', '69.90');
        $this->pay('69.90')->assertCreated()->assertJsonPath('data.balance', '0.00');
    }

    public function test_nobody_can_pay_more_than_they_owe(): void
    {
        $this->pay('60')->assertCreated();
        $this->pay('40.01')->assertUnprocessable()->assertJsonStructure(['error' => ['amount_paid']]);
        $this->assertDatabaseCount('dues_payments', 1);
    }

    public function test_correcting_or_deleting_a_payment_updates_later_balances(): void
    {
        $first = $this->pay('30')->json('data.id');
        $second = $this->pay('20')->json('data.id');

        $this->putJson("/api/dues_payments/$first", ['amount_paid' => 50, 'paid_on' => '2026-03-01'])->assertOk();
        $this->getJson("/api/dues_payments/$second")->assertJsonPath('data.balance', '30.00');

        $this->deleteJson("/api/dues_payments/$first")->assertOk();
        $this->getJson("/api/dues_payments/$second")->assertJsonPath('data.balance', '80.00');
    }

    public function test_dues_cannot_drop_below_what_was_paid(): void
    {
        $id = $this->pay('60')->json('data.id');
        $this->putJson("/api/dues/{$this->dues->id}", ['amount' => 50, 'year' => 2026])->assertUnprocessable();
        $this->putJson("/api/dues/{$this->dues->id}", ['amount' => 80, 'year' => 2026])->assertOk()->assertJsonPath('data.collected', '60.00');
        $this->getJson("/api/dues_payments/$id")->assertJsonPath('data.balance', '20.00');
        $this->deleteJson("/api/dues/{$this->dues->id}")->assertConflict();
    }

    public function test_one_set_of_dues_a_year_for_each_church(): void
    {
        $this->postJson('/api/dues', ['amount' => 50, 'year' => 2026])->assertUnprocessable();
        $this->actingAs(User::factory()->create())->postJson('/api/dues', ['amount' => 50, 'year' => 2026])->assertCreated();
    }

    public function test_the_statement_lists_who_still_owes(): void
    {
        Member::factory()->create(['first_name' => 'Zed']);
        $this->pay('25');

        $this->getJson("/api/dues/{$this->dues->id}/statement")->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['member_id' => $this->member->id, 'paid' => '25.00', 'balance' => '75.00'])
            ->assertJsonFragment(['paid' => '0.00', 'balance' => '100.00']);
    }

    public function test_giving_cannot_be_recorded_for_another_churchs_member(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/tithes', ['member_id' => $this->member->id, 'amount_paid' => 5, 'paid_on' => '2026-01-01'])->assertUnprocessable();
        $this->pay('5')->assertUnprocessable();
    }

    public function test_impossible_amounts_and_dates_are_refused(): void
    {
        foreach (['0', '-5', '1.234', 'abc', '1e3'] as $amount) {
            $this->pay($amount)->assertUnprocessable();
        }
        $this->pay('5', ['paid_on' => now()->addDay()->toDateString()])->assertUnprocessable();
    }

    public function test_the_record_says_who_entered_it(): void
    {
        $this->postJson('/api/tithes', ['member_id' => $this->member->id, 'amount_paid' => '12.50', 'paid_on' => '2026-01-01', 'user_id' => 9999])->assertCreated();
        $this->assertDatabaseHas('tithes', ['user_id' => auth()->id(), 'amount_paid' => 12.50]);
    }

    public function test_the_summary_hides_giving_from_a_secretary(): void
    {
        $this->travelTo('2026-12-29');
        $this->pay('10');
        $this->getJson('/api/summary')->assertOk()->assertJsonPath('data.giving.dues.2', '10.00')->assertJsonPath('data.members', 1);

        $secretary = User::factory()->role(Role::SECRETARY)->create();
        $this->actingAs($secretary)->getJson('/api/summary')->assertOk()->assertJsonMissingPath('data.giving');
    }
}
