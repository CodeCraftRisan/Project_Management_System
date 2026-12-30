<?php

namespace App\Http\Controllers;

use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $counts = Task::query()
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

        return inertia('Dashboard', $props);
    }
}
