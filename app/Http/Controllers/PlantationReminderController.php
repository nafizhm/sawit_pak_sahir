<?php

namespace App\Http\Controllers;

use App\PlantationReminders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlantationReminderController extends Controller
{
    public function index(Request $request, PlantationReminders $reminders): View
    {
        Gate::authorize('menu-access', ['plantation_reminders', 'read']);
        $data = $request->validate(['type' => 'nullable|in:fertilization_due,installment_due,cash_advance']);
        $items = $reminders->forUser($request->user());
        if (! empty($data['type'])) {
            $items = $items->where('type', $data['type'])->values();
        }

        return view('admin.plantation-reminders', ['reminders' => $items, 'type' => $data['type'] ?? '']);
    }
}
