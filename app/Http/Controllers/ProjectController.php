<?php

namespace App\Http\Controllers;

use App\Support\ListQuery;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = Project::with(['createdBy', 'updatedBy']);

        $projects = ListQuery::paginate($query);

        return inertia("Project/Index", [
            "projects" => ProjectResource::collection($projects),
            'queryParams' => request()->query() ?: null,
            'success' => session('success'),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return inertia("Project/Create");
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProjectRequest $request)
    {
        $data = $request->validated();
        $image = $request->file('image');
        unset($data['image']);
        $data['created_by'] = Auth::id();
        $data['updated_by'] = Auth::id();
        if ($image) {
            $data['image_path'] = $image->store('project/' . Str::random(), 'public');
        }
        Project::create($data);

        return to_route('project.index')
            ->with('success', 'Project was created');
    }

    /**
     * Display the specified resource.
     */
    public function show(Project $project)
    {
        $query = $project->tasks()->getQuery()->with(Task::LIST_RELATIONS);

        $tasks = ListQuery::paginate($query);
        return inertia('Project/Show', [
            'project' => new ProjectResource($project),
            "tasks" => TaskResource::collection($tasks),
            'queryParams' => request()->query() ?: null,
            'success' => session('success'),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Project $project)
    {
        return inertia('Project/Edit', [
            'project' => new ProjectResource($project),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProjectRequest $request, Project $project)
    {
        $data = $request->validated();
        $image = $request->file('image');
        unset($data['image']);
        $data['updated_by'] = Auth::id();
        $previous = $project->image_path;
        if ($image) {
            $data['image_path'] = $image->store('project/'.Str::random(), 'public');
        }
        $project->update($data);
        if ($image && $previous && str_starts_with($previous, 'project/')) {
            Storage::disk('public')->delete($previous);
        }

        return to_route('project.index')
            ->with('success', "Project \"$project->name\" was updated");
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project)
    {
        if ($project->tasks()->exists()) {
            return back()->withErrors(['project' => 'Move or delete the tasks before deleting this project.']);
        }

        $name = $project->name;
        $project->delete();
        if (str_starts_with((string) $project->image_path, 'project/')) {
            Storage::disk('public')->delete($project->image_path);
        }
        return to_route('project.index')
            ->with('success', "Project \"$name\" was deleted");
    }
}
