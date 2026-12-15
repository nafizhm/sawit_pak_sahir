<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkerDebt;
use App\Models\WorkerDebtInstallment;
use App\Models\WorkerDebtPayment;
use App\PlantationReminders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlantationRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_fourth_month_notice_starts_seven_days_before_and_never_forgives_debt(): void
    {
        $owner = User::factory()->create(['is_super_admin' => true]);
        $debt = $this->cycle();
        $feed = new PlantationReminders;
        $this->travelTo(now()->setDate(2026, 11, 23)->midDay());
        $this->assertSame(0, $feed->forUser($owner)->where('type', 'fertilization_due')->count());
        $this->travelTo(now()->setDate(2026, 11, 24)->midDay());
        $this->assertSame(1, $feed->forUser($owner)->where('type', 'fertilization_due')->count());
        $this->travelTo(now()->setDate(2027, 1, 2)->midDay());

        $items = $feed->forUser($owner);

        $this->assertSame(100000, $items->where('type', 'installment_due')->first()['amount']);
        $this->assertSame(100000, $debt->balance());
        $this->assertSame('Tenor selesai, saldo belum lunas', $debt->status());
        $this->actingAs($owner)->get(route('plantation-reminders.index'))->assertOk()->assertSee('Siklus pupuk selesai');
    }

    public function test_repayment_updates_due_amount_and_new_cycle_suppresses_old_schedule_notice(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $owner = User::factory()->create(['is_super_admin' => true]);
        $debt = $this->cycle();
        WorkerDebtPayment::factory()->create(['worker_debt_id' => $debt->id, 'amount' => 100000]);
        $feed = new PlantationReminders;
        $this->assertSame(0, $feed->forUser($owner)->where('type', 'installment_due')->count());
        $this->assertSame(1, $feed->forUser($owner)->where('type', 'fertilization_due')->count());
        WorkerDebt::factory()->create(['worker_id' => $debt->worker_id, 'issued_on' => '2026-12-01']);

        $this->assertSame(0, $feed->forUser($owner)->where('key', 'fertilization_due:'.$debt->id)->count());
        $this->assertDatabaseCount('worker_debts', 2);
    }

    public function test_reminders_are_scoped_and_cancelled_debts_are_excluded(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 13)->midDay());
        $own = $this->cycle();
        $other = $this->cycle();
        WorkerDebt::factory()->create(['worker_id' => $own->worker_id, 'cancelled_at' => now(), 'description' => 'Tagihan Dibatalkan']);
        $account = User::factory()->create(['user_type' => 'pekerja', 'worker_id' => $own->worker_id, 'permissions' => ['plantation_reminders' => ['read' => true], 'dashboard' => ['read' => true]]]);
        $this->actingAs($account)->get(route('plantation-reminders.index'))->assertOk()
            ->assertViewHas('reminders', fn ($rows) => $rows->every(fn ($row) => $row['debt_id'] === $own->id))->assertDontSee('Tagihan Dibatalkan');
        $this->get(route('dashboard'))->assertOk()->assertSee('Pengingat');
        $this->get(route('plantation-reminders.index', ['type' => 'fertilization_due']))->assertOk()->assertViewHas('reminders', fn ($rows) => $rows->count() === 1);
        $this->actingAs(User::factory()->create(['user_type' => 'admin', 'permissions' => []]))->get(route('plantation-reminders.index'))->assertForbidden();
    }

    private function cycle(): WorkerDebt
    {
        $debt = WorkerDebt::factory()->create(['issued_on' => '2026-09-01', 'principal' => 100000, 'total_cost' => 200000]);
        for ($index = 0; $index < 4; $index++) {
            WorkerDebtInstallment::factory()->create(['worker_debt_id' => $debt->id, 'sequence' => $index + 1, 'due_month' => Carbon::parse('2026-09-01')->addMonths($index)->toDateString(), 'amount' => 25000]);
        }

        return $debt;
    }
}
