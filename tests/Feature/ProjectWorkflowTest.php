<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->owner = User::factory()->create(['role' => 'admin']);
    $this->member = User::factory()->create(['role' => 'manager']);
    $this->actingAs($this->owner);
    $this->project = Project::create([
        'name' => 'Office rollout', 'status' => 'pending',
        'created_by' => $this->owner->id, 'updated_by' => $this->owner->id,
    ]);
    $this->payload = [
        'name' => 'Check inventory', 'status' => 'pending', 'priority' => 'high',
        'assigned_user_id' => $this->member->id, 'project_id' => $this->project->id,
    ];
    $this->task = fn (array $overrides = []) => Task::create(array_replace(
        $this->payload,
        ['created_by' => $this->owner->id, 'updated_by' => $this->owner->id],
        $overrides
    ));
});

it('creates a project with the authenticated creator and no invented deadline', function () {
    $this->post(route('project.store'), [
        'name' => 'Asset audit', 'status' => 'pending', 'created_by' => $this->member->id,
    ])->assertRedirect(route('project.index'));

    $this->get(route('project.index', ['name' => 'Asset']))
        ->assertInertia(fn (Assert $page) => $page->component('Project/Index')
            ->has('projects.data', 1)
            ->where('projects.data.0.name', 'Asset audit')
            ->where('projects.data.0.due_date', null)
            ->where('projects.data.0.createdBy.id', $this->owner->id));
});

it('assigns a task and records the editor when the assignee completes it', function () {
    $this->post(route('task.store'), $this->payload)->assertRedirect(route('task.index'));
    $task = Task::sole();
    $this->assertDatabaseHas('tasks', $this->payload + ['created_by' => $this->owner->id]);

    $this->actingAs($this->member)->put(route('task.update', $task), [
        ...$this->payload, 'status' => 'completed',
    ])->assertRedirect(route('task.index'));

    $this->assertDatabaseHas('tasks', [
        'id' => $task->id, 'status' => 'completed',
        'created_by' => $this->owner->id, 'updated_by' => $this->member->id,
    ]);
});

it('rejects an invalid task without saving it', function ($field, $value) {
    $this->post(route('task.store'), [...$this->payload, $field => $value])
        ->assertSessionHasErrors($field);
    $this->assertDatabaseCount('tasks', 0);
})->with([
    'unknown assignee' => ['assigned_user_id', 99999],
    'unknown project' => ['project_id', 99999],
    'missing name' => ['name', ''],
    'invalid priority' => ['priority', 'urgent'],
    'invalid status' => ['status', 'closed'],
    'invalid due date' => ['due_date', 'not-a-date'],
]);

it('keeps My Tasks scoped to the signed-in user when filtering', function () {
    ($this->task)();
    $mine = ($this->task)(['assigned_user_id' => $this->owner->id]);
    ($this->task)(['assigned_user_id' => $this->owner->id, 'status' => 'completed']);

    $this->get(route('task.myTasks', ['status' => 'pending']))
        ->assertInertia(fn (Assert $page) => $page->component('Task/Index')
            ->where('mine', true)->has('tasks.data', 1)
            ->where('tasks.data.0.id', $mine->id)->where('tasks.data.0.due_date', null));
});

it('keeps project filters and sorting across pages', function () {
    $other = $this->project->replicate();
    $other->save();
    ($this->task)(['project_id' => $other->id]);
    ($this->task)(['status' => 'completed']);
    foreach (range(1, 11) as $i) {
        ($this->task)(['name' => sprintf('Device %02d', $i)]);
    }
    $url = route('project.show', $this->project);
    $this->get($url.'?status=pending&sort_field=name&sort_direction=asc')
        ->assertInertia(fn (Assert $page) => $page->component('Project/Show')
            ->where('tasks.meta.total', 11)->where('tasks.data.0.name', 'Device 01')
            ->where('tasks.links.next', fn ($link) => str_starts_with($link, $url.'?')
                && str_contains($link, 'status=pending') && str_contains($link, 'sort_field=name')
                && str_contains($link, 'sort_direction=asc') && str_contains($link, 'page=2')));
});

it('validates list ordering before querying', function () {
    $this->getJson(route('task.index', ['sort_field' => 'missing', 'sort_direction' => 'sideways']))
        ->assertUnprocessable()->assertJsonValidationErrors(['sort_field', 'sort_direction']);
});

it('shows personal and team counts and excludes completed tasks from active work', function () {
    ($this->task)();
    ($this->task)(['assigned_user_id' => $this->owner->id]);
    ($this->task)(['assigned_user_id' => $this->owner->id, 'status' => 'completed']);
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('totalPendingTasks', 2)->where('myPendingTasks', 1)
        ->where('myCompletedTasks', 1)->where('totalProgressTasks', 0)
        ->has('activeTasks.data', 1));
});

it('prevents deletion of a project with linked tasks', function () {
    ($this->task)();
    $this->delete(route('project.destroy', $this->project))->assertSessionHasErrors('project');
    $this->assertDatabaseCount('projects', 1);
    $this->assertDatabaseCount('tasks', 1);
});

it('deletes only the uploaded task image and preserves sibling files', function () {
    Storage::fake('public');
    $this->post(route('task.store'), $this->payload + [
        'image' => UploadedFile::fake()->image('device.jpg'),
    ])->assertRedirect(route('task.index'));
    $task = Task::sole();
    $sibling = dirname($task->image_path).'/notes.txt';
    Storage::disk('public')->put($sibling, 'Keep');
    Storage::disk('public')->assertExists($task->image_path);
    $this->delete(route('task.destroy', $task))->assertRedirect(route('task.index'));
    Storage::disk('public')->assertMissing($task->image_path)->assertExists($sibling);
});

it('redirects unverified accounts before showing team tasks', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('task.index'))->assertRedirect(route('verification.notice'));
});

it('allows an empty project to be renamed and deleted', function () {
    $this->put(route('project.update', $this->project), [
        'name' => 'Revised rollout', 'status' => 'in_progress',
    ])->assertRedirect(route('project.index'));
    $this->assertDatabaseHas('projects', ['id' => $this->project->id, 'name' => 'Revised rollout']);
    $this->delete(route('project.destroy', $this->project))->assertRedirect(route('project.index'));
    $this->assertDatabaseMissing('projects', ['id' => $this->project->id]);
});

it('filters users by email and preserves a valid user-specific sort', function () {
    $this->get(route('user.index', ['email' => $this->member->email, 'sort_field' => 'email']))
        ->assertInertia(fn (Assert $page) => $page->component('User/Index')
            ->has('users.data', 1)->where('users.data.0.id', $this->member->id));
});
