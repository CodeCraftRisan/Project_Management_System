<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TaskResource;
use App\Http\Resources\UserResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\ListQuery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TaskController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->listing(false);
    }

    private function listing(bool $mine)
    {
        $query = Task::query()->with(Task::LIST_RELATIONS);
        if ($mine) {
            $query->where('assigned_user_id', Auth::id());
        }

        $tasks = ListQuery::paginate($query);

        return inertia("Task/Index", [
            'mine' => $mine,
            "tasks" => TaskResource::collection($tasks),
            'queryParams' => request()->query() ?: null,
            'success' => session('success'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $projects = Project::with(['createdBy', 'updatedBy'])->orderBy('name')->get();
        $users = User::query()->orderBy('name', 'asc')->get();

        return inertia("Task/Create", [
            'projects' => ProjectResource::collection($projects),
            'users' => UserResource::collection($users),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTaskRequest $request)
    {
        $data = $request->validated();
        $image = $request->file('image');
        unset($data['image']);
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();
        if ($image) {
            $data['image_path'] = $image->store('task/' . Str::random(), 'public');
        }
        Task::create($data);

        return to_route('task.index')
            ->with('success', 'Task was created');
    }

    /**
     * Display the specified resource.
     */
    public function show(Task $task)
    {
        return inertia('Task/Show', [
            'task' => new TaskResource($task),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Task $task)
    {
        $projects = Project::with(['createdBy', 'updatedBy'])->orderBy('name')->get();
        $users = User::query()->orderBy('name', 'asc')->get();

        return inertia("Task/Edit", [
            'task' => new TaskResource($task),
            'projects' => ProjectResource::collection($projects),
            'users' => UserResource::collection($users),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTaskRequest $request, Task $task)
    {
        $data = $request->validated();
        $image = $request->file('image');
        unset($data['image']);
        $data['updated_by'] = Auth::id();
        $previous = $task->image_path;
        if ($image) {
            $data['image_path'] = $image->store('task/'.Str::random(), 'public');
        }
        $task->update($data);
        if ($image && $previous && str_starts_with($previous, 'task/')) {
            Storage::disk('public')->delete($previous);
        }

        return to_route('task.index')
            ->with('success', "Task \"$task->name\" was updated");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Task $task)
    {
        $name = $task->name;
        $task->delete();
        if (str_starts_with((string) $task->image_path, 'task/')) {
            Storage::disk('public')->delete($task->image_path);
        }
        return to_route('task.index')
            ->with('success', "Task \"$name\" was deleted");
    }

    public function status(Task $task)
    {
        $data = request()->validate(['status' => ['required', 'in:pending,in_progress,completed']]);
        $task->update(['status' => $data['status'], 'updated_by' => Auth::id()]);

        return back()->with('success', 'Task status updated.');
    }

    public function myTasks()
    {
        return $this->listing(true);
    }
}
