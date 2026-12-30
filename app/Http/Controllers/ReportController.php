<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Item;
use App\Models\Project;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private function ledger(Request $request)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($request->filled('from') ? '|after_or_equal:from' : ''),
            'item_id' => 'nullable|integer|exists:items,id',
            'direction' => 'nullable|in:in,out',
        ]);
        $query = StockMovement::with(['item:id,sku,name,unit', 'employee:id,code,name', 'user:id,name']);
        foreach (['direction', 'item_id'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', $filters['from'].' 00:00:00');
        }
        if (isset($filters['to'])) {
            $query->where('created_at', '<', $request->date('to', '!Y-m-d')->addDay());
        }

        return [$query, $filters];
    }

    public function index(Request $request)
    {
        [$query, $filters] = $this->ledger($request);
        $amounts = (clone $query)->toBase()->selectRaw('direction, SUM(quantity * cost_paisa) AS amount')
            ->groupBy('direction')->pluck('amount', 'direction');

        return inertia('Reports', [
            'entries' => $query->latest('id')->paginate(15)->appends($filters),
            'items' => Item::orderBy('sku')->get(['id', 'sku', 'name']),
            'filters' => $filters,
            'amounts' => $amounts,
            'timezone' => config('app.timezone'),
        ]);
    }

    public function export(Request $request)
    {
        $request->validate(['sheet' => 'sometimes|in:employees,projects,inventory,ledger']);

        return match ($request->input('sheet', 'ledger')) {
            'employees' => $this->csv('employees', ['Code', 'Employee', 'Department', 'Position', 'Start date', 'Status'],
                Employee::query(), fn ($row) => [$row->code, $row->name, $row->department, $row->position,
                    $row->joined_on, $row->active ? 'Active' : 'Inactive']),
            'projects' => $this->csv('projects', ['Project', 'Status', 'Due date', 'Tasks', 'Completed'],
                Project::withCount(['tasks', 'tasks as completed' => fn ($tasks) => $tasks->where('status', 'completed')]),
                fn ($row) => [$row->name, $row->status, $row->due_date, $row->tasks_count, $row->completed]),
            'inventory' => $this->csv('inventory', ['SKU', 'Item', 'Unit', 'Quantity', 'Reorder at', 'Low stock', 'Unit cost BDT', 'Value BDT'],
                Item::query(), fn ($row) => [$row->sku, $row->name, $row->unit, $row->quantity, $row->reorder_at,
                    $row->quantity <= $row->reorder_at ? 'Yes' : 'No', $this->bdt($row->cost_paisa),
                    $this->bdt($row->cost_paisa * $row->quantity)]),
            default => $this->csv('stock-ledger', ['Date ('.config('app.timezone').')', 'SKU', 'Item', 'Direction',
                'Quantity', 'Unit', 'Unit cost BDT', 'Value BDT', 'Balance', 'Issued to', 'Reference', 'Recorded by'],
                $this->ledger($request)[0], fn ($row) => [$row->created_at->toDateTimeString(), $row->item->sku,
                    $row->item->name, $row->direction, $row->quantity, $row->item->unit, $this->bdt($row->cost_paisa),
                    $this->bdt($row->quantity * $row->cost_paisa), $row->balance, $row->employee?->code ?? '',
                    $row->reference, $row->user->name]),
        };
    }

    private function bdt(int $paisa): string
    {
        return number_format($paisa / 100, 2, '.', '');
    }

    private function csv(string $name, array $headings, $query, callable $values)
    {
        return response()->streamDownload(function () use ($query, $headings, $values) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $headings, ',', '"', '');
            foreach ($query->lazyByIdDesc(300) as $row) {
                $safe = array_map(fn ($cell) => preg_match('/^[\s\p{C}]*[=+@-]/u', (string) $cell)
                    ? "'".$cell : $cell, $values($row));
                fputcsv($file, $safe, ',', '"', '');
            }
            fclose($file);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
