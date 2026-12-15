<?php

namespace App;

use App\Models\User;
use App\Models\WorkerDebt;
use Illuminate\Support\Collection;

class PlantationReminders
{
    /** @return Collection<int, array{key: string, debt_id: int, type: string, title: string, message: string, amount: int, worker_name: string, due_on: string}> */
    public function forUser(User $user): Collection
    {
        $debts = WorkerDebt::visibleTo($user)->whereNull('cancelled_at')->whereDate('issued_on', '<=', today()->toDateString())
            ->with(['installments', 'payments'])->orderBy('issued_on')->orderBy('id')->get();
        $items = collect();
        foreach ($debts as $debt) {
            $balance = $debt->balance();
            $paid = (int) $debt->payments->whereNull('cancelled_at')->sum('amount');
            $due = $debt->kind === 'fertilizer'
                ? (int) $debt->installments->filter(fn ($installment) => $installment->due_month->lte(today()->startOfMonth()))->sum('amount')
                : $debt->principal;
            $outstanding = min($balance, max(0, $due - $paid));
            if ($outstanding > 0) {
                $type = $debt->kind === 'fertilizer' ? 'installment_due' : 'cash_advance';
                $items->push([
                    'key' => $type.':'.$debt->id, 'debt_id' => $debt->id, 'type' => $type,
                    'title' => $debt->kind === 'fertilizer' ? 'Cicilan pupuk / tunggakan belum dibayar' : 'Kasbon masih tersisa',
                    'message' => $debt->description, 'amount' => $outstanding, 'worker_name' => $debt->worker_name,
                    'due_on' => today()->startOfMonth()->toDateString(),
                ]);
            }
            if ($debt->kind !== 'fertilizer') {
                continue;
            }
            $fourthMonth = $debt->issued_on->startOfMonth()->addMonths(3);
            $replacement = $debts->contains(fn (WorkerDebt $other) => $other->worker_id === $debt->worker_id && $other->kind === 'fertilizer'
                && $other->id !== $debt->id && $other->issued_on->gte($fourthMonth) && $other->issued_on->gt($debt->issued_on));
            if (today()->gte($fourthMonth->subDays(7)) && ! $replacement) {
                $items->push([
                    'key' => 'fertilization_due:'.$debt->id, 'debt_id' => $debt->id, 'type' => 'fertilization_due',
                    'title' => today()->gt($fourthMonth->endOfMonth()) ? 'Siklus pupuk selesai; periksa jadwal berikutnya' : 'Pengingat pemupukan bulan ke-4',
                    'message' => $debt->description.' - jadwal baru belum dicatat. Saldo utang tidak dihapus otomatis.',
                    'amount' => $balance, 'worker_name' => $debt->worker_name, 'due_on' => $fourthMonth->toDateString(),
                ]);
            }
        }

        return $items->sortBy(fn (array $item) => [$item['type'] === 'fertilization_due' ? 0 : 1, $item['due_on'], $item['debt_id']])->values();
    }
}
