<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => 'nullable|string|max:100', 'stock' => 'nullable|in:low']);
        $items = Item::query();
        if ($request->filled('q')) {
            $term = '%'.$filters['q'].'%';
            $items->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }
        if ($request->filled('stock')) {
            $items->low();
        }

        return inertia('Inventory', [
            'items' => $items->orderBy('name')->orderBy('id')->paginate(12)->appends($filters),
            'employees' => Employee::where('active', true)->orderBy('name')->get(['id', 'name', 'code']),
            'filters' => $filters,
            'low' => Item::low()->count(),
        ]);
    }

    private function fields(Request $request, ?Item $item = null): array
    {
        $request->merge(['sku' => strtoupper((string) $request->string('sku'))]);
        $data = $request->validate([
            'sku' => ['required', 'alpha_dash:ascii', 'max:40', Rule::unique('items')->ignore($item?->id)],
            'name' => 'required|string|max:120',
            'unit' => 'required|string|max:20',
            'reorder_at' => 'required|integer|min:0|max:10000000',
            'cost' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
        ]);
        if ($item && ($data['unit'] !== $item->unit || $data['sku'] !== $item->sku)) {
            throw ValidationException::withMessages(['sku' => 'SKU and unit are permanent. Add a new item instead.']);
        }
        $data['cost_paisa'] = (int) round($data['cost'] * 100);
        unset($data['cost']);
        return $data;
    }

    public function store(Request $request)
    {
        Item::create($this->fields($request));
        return to_route('inventory.index')->with('success', 'Item added. Receive stock to set its balance.');
    }

    public function update(Request $request, Item $item)
    {
        $item->update($this->fields($request, $item));
        return back()->with('success', 'Item updated.');
    }

    public function move(Request $request, Item $item)
    {
        $data = $request->validate([
            'direction' => 'required|in:in,out',
            'quantity' => 'required|integer|min:1|max:10000000',
            'reference' => 'required|string|max:160',
            'request_id' => 'required|uuid|unique:stock_movements',
            'employee_id' => ['nullable', 'prohibited_if:direction,in', 'integer',
                Rule::exists('employees', 'id')->where('active', true)],
        ]);

        try {
            DB::transaction(function () use ($data, $item, $request) {
                $delta = (int) $data['quantity'] * ($data['direction'] === 'in' ? 1 : -1);
                // Check and change the balance in one write, including on SQLite.
                $changed = Item::whereKey($item->id)
                    ->whereBetween('quantity', [max(0, -$delta), 10000000 - max(0, $delta)])
                    ->increment('quantity', $delta);
                if (! $changed) {
                    throw ValidationException::withMessages(['quantity' => $delta < 0
                        ? 'Not enough stock available.' : 'Balance cannot exceed 10,000,000 units.']);
                }
                if (! empty($data['employee_id'])) {
                    $recipient = Employee::lockForUpdate()->find($data['employee_id']);
                    if (! $recipient?->active) {
                        throw ValidationException::withMessages(['employee_id' => 'Choose an active employee.']);
                    }
                }
                $item->refresh();
                StockMovement::create($data + [
                    'item_id' => $item->id, 'user_id' => $request->user()->id,
                    'balance' => $item->quantity, 'cost_paisa' => $item->cost_paisa,
                ]);
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            if (! StockMovement::where('request_id', $data['request_id'])->exists()) {
                throw $e;
            }
            throw ValidationException::withMessages(['request_id' => 'Movement already recorded.']);
        }

        return back()->with('success', 'Stock movement recorded.');
    }
}
