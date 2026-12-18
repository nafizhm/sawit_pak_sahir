<?php

namespace App\Http\Controllers;

use App\Models\TransactionCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionCategoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('menu-access', ['finance_categories', 'read']);

        return view($request->ajax() ? 'admin.finance.category-list' : 'admin.finance.categories', [
            'categories' => TransactionCategory::withCount('transactions')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('menu-access', ['finance_categories', 'create']);

        return $this->form(new TransactionCategory);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('menu-access', ['finance_categories', 'create']);
        TransactionCategory::create($this->validateData($request, new TransactionCategory));

        return response()->json(['message' => 'Kategori transaksi berhasil disimpan.']);
    }

    public function edit(TransactionCategory $category): View
    {
        Gate::authorize('menu-access', ['finance_categories', 'update']);

        return $this->form($category);
    }

    public function update(Request $request, TransactionCategory $category): JsonResponse
    {
        Gate::authorize('menu-access', ['finance_categories', 'update']);
        $data = $this->validateData($request, $category);
        DB::transaction(function () use ($category, $data): void {
            $category = TransactionCategory::lockForUpdate()->findOrFail($category->id);
            if ($category->name !== $data['name'] && $category->transactions()->whereNotNull('worker_share_payment_id')->exists()) {
                throw ValidationException::withMessages(['name' => 'Kategori pencairan bagi hasil tidak dapat diganti namanya.']);
            }
            if ($category->type !== $data['type'] && $category->transactions()->exists()) {
                throw ValidationException::withMessages(['type' => 'Jenis kategori yang sudah digunakan tidak dapat diubah.']);
            }
            $category->update($data);
        });

        return response()->json(['message' => 'Kategori transaksi berhasil diperbarui.']);
    }

    public function destroy(TransactionCategory $category): JsonResponse
    {
        Gate::authorize('menu-access', ['finance_categories', 'delete']);
        DB::transaction(function () use ($category): void {
            $category = TransactionCategory::lockForUpdate()->findOrFail($category->id);
            if ($category->transactions()->exists()) {
                throw ValidationException::withMessages(['category' => 'Kategori sudah digunakan transaksi. Nonaktifkan kategori jika tidak dipakai lagi.']);
            }
            $category->delete();
        });

        return response()->json(['message' => 'Kategori transaksi berhasil dihapus.']);
    }

    private function form(TransactionCategory $category): View
    {
        return view('admin.finance.modal', [
            'item' => $category, 'title' => $category->exists ? 'Edit Kategori Transaksi' : 'Tambah Kategori Transaksi',
            'action' => $category->exists ? route('finance.categories.update', $category) : route('finance.categories.store'),
            'fields' => 'admin.finance.category-fields',
        ]);
    }

    /** @return array{name: string, type: string, active: bool|int|string} */
    private function validateData(Request $request, TransactionCategory $category): array
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('transaction_categories')->ignore($category)],
            'type' => ['required', Rule::in(array_keys(TransactionCategory::TYPES))],
            'active' => 'required|boolean',
        ], [], ['name' => 'nama kategori', 'type' => 'jenis transaksi']);
    }
}
