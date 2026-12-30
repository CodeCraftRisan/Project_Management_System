<?php

namespace App\Http\Controllers;

use App\Models\Item;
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
        [$query] = $this->ledger($request);

        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, ['Date ('.config('app.timezone').')', 'SKU', 'Item', 'Direction', 'Quantity',
                'Unit', 'Unit cost BDT', 'Value BDT', 'Balance', 'Issued to', 'Reference', 'Recorded by'], ',', '"', '');
            foreach ($query->lazyByIdDesc(300) as $row) {
                $cells = [$row->created_at->toDateTimeString(), $row->item->sku, $row->item->name,
                    $row->direction, $row->quantity, $row->item->unit, number_format($row->cost_paisa / 100, 2, '.', ''),
                    number_format($row->quantity * $row->cost_paisa / 100, 2, '.', ''), $row->balance,
                    $row->employee?->code ?? '', $row->reference, $row->user->name];
                $safe = array_map(fn ($cell) => preg_match('/^[\\s\\p{C}]*[=+@-]/u', (string) $cell)
                    ? "'".$cell : $cell, $cells);
                fputcsv($file, $safe, ',', '"', '');
            }
            fclose($file);
        }, 'stock-ledger.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
