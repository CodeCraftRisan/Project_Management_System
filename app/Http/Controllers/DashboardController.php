<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Employee;
use App\Models\Item;
use App\Models\Project;
use App\Models\StockMovement;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $operations = $request->user()->can('operate');
        $counts = Task::query()
            ->when(! $operations, fn ($query) => $query->where('assigned_user_id', $userId))
            ->select('status')
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN assigned_user_id = ? THEN 1 ELSE 0 END) AS mine', [$userId])
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $props = [];
        foreach (['pending' => 'Pending', 'in_progress' => 'Progress', 'completed' => 'Completed'] as $status => $label) {
            $props["total{$label}Tasks"] = (int) ($counts[$status]->total ?? 0);
            $props["my{$label}Tasks"] = (int) ($counts[$status]->mine ?? 0);
        }

        $props['activeTasks'] = TaskResource::collection(
            Task::with(Task::LIST_RELATIONS)
                ->whereIn('status', ['pending', 'in_progress'])
                ->where('assigned_user_id', $userId)
                ->latest('id')
                ->limit(10)
                ->get()
        );

        if ($operations) {
            $props['overview'] = [
                'employees' => Employee::where('active', true)->count(),
                'projects' => Project::where('status', '!=', 'completed')->count(),
                'items' => Item::count(),
                'low' => Item::low()->count(),
                'alerts' => Item::low()->orderBy('quantity')->limit(5)->get(),
                'value' => Item::selectRaw('SUM(quantity * cost_paisa) AS amount')->value('amount') ?? 0,
                'recent' => StockMovement::with(['item:id,sku,name,unit', 'user:id,name'])->latest('id')->limit(5)->get(),
            ];
        }

        return inertia('Dashboard', $props);
    }
}
