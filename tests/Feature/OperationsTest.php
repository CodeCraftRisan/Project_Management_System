<?php

use App\Models\Employee;
use App\Models\Item;
use App\Models\Project;
use App\Models\StockMovement;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->manager = User::factory()->create(['role' => 'manager']);
    $this->staff = User::factory()->create();
    $this->actingAs($this->manager);
    $this->person = [
        'code' => 'HR-09', 'name' => 'Demo User', 'department' => 'Support',
        'position' => 'Technician', 'email' => 'demo@example.test', 'active' => true,
        'joined_on' => '2026-02-01',
    ];
    $this->item = Item::create(['name' => 'Mouse', 'unit' => 'pcs', 'sku' => 'IT-1',
        'reorder_at' => 2, 'cost_paisa' => 5050]);
    $this->move = fn ($direction, $quantity, $extra = []) => $this->post(
        route('inventory.move', $this->item),
        [...['direction' => $direction, 'quantity' => $quantity, 'reference' => 'PO-05',
            'request_id' => (string) Str::uuid()], ...$extra]
    );
});

it('restricts operational routes even on direct navigation', function ($route) {
    $this->actingAs($this->staff)->get(route($route))->assertForbidden();
})->with(['user.index', 'project.index', 'task.index', 'employees.index', 'inventory.index', 'reports.index', 'reports.export']);

it('prevents staff writes and managers from administering accounts', function () {
    $this->actingAs($this->staff)->post(route('employees.store'), $this->person)->assertForbidden();
    ($this->move)('in', 5)->assertForbidden();
    $this->actingAs($this->manager)->get(route('user.index'))->assertForbidden();
    $this->put(route('user.update', $this->staff), ['role' => 'admin'])->assertForbidden();
    $this->assertDatabaseCount('stock_movements', 0);
});

it('allows role changes only by another administrator', function () {
    $this->actingAs($this->admin);
    foreach ([$this->staff, $this->admin] as $account) {
        $response = $this->put(route('user.update', $account), [
            'name' => $account->name, 'email' => $account->email, 'role' => 'manager',
        ]);
        $account->is($this->admin) ? $response->assertSessionHasErrors('role') : $response->assertSessionHasNoErrors();
    }
    expect($this->staff->refresh()->role)->toBe('manager');
    expect($this->admin->refresh()->role)->toBe('admin');
    $this->delete(route('user.destroy', $this->admin))->assertSessionHasErrors('account');
});

it('bootstraps only a verified admin and never grants a role through registration', function () {
    auth()->logout();
    $this->post('/register', ['name'=>'Visitor', 'email'=>'visitor@example.test', 'role'=>'admin',
        'password'=>'Example!1234', 'password_confirmation'=>'Example!1234']);
    $visitor = User::whereEmail('visitor@example.test')->firstOrFail();
    expect($visitor->role)->toBe('employee');
    $this->artisan('erp:admin', ['email'=>$visitor->email])->assertFailed();
    $visitor->markEmailAsVerified();
    $this->artisan('erp:admin', ['email'=>$visitor->email])->assertSuccessful();
    expect($visitor->refresh()->role)->toBe('admin');
});

it('limits employees to assigned tasks and status changes', function () {
    $project = Project::create(['name'=>'Rollout', 'status'=>'pending', 'created_by'=>$this->admin->id,
        'updated_by'=>$this->admin->id]);
    $task = Task::create(['project_id'=>$project->id, 'name'=>'Test devices', 'status'=>'pending',
        'priority'=>'medium','assigned_user_id'=>$this->staff->id, 'created_by'=>$this->admin->id,
        'updated_by'=>$this->admin->id]);
    $this->actingAs($this->staff)->get(route('task.show',$task))->assertInertia(fn (Assert $page) =>
        $page->missing('task.project.description')->missing('task.createdBy.email'));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->missing('overview'));
    $this->put(route('task.update',$task), ['name'=>'Changed'])->assertForbidden();
    $this->patch(route('task.status',$task), ['status'=>'completed','name'=>'Changed'])->assertSessionHasNoErrors();
    expect($task->refresh()->status)->toBe('completed')->and($task->name)->toBe('Test devices');
    $this->actingAs(User::factory()->create())->get(route('task.show',$task))->assertForbidden();
    $this->patch(route('task.status',$task), ['status'=>'pending'])->assertForbidden();
});

it('maintains a searchable roster and rejects duplicates and inactive recipients', function () {
    $this->post(route('employees.store'), $this->person)->assertSessionHasNoErrors();
    $employee = Employee::sole();
    $this->post(route('employees.store'), $this->person)->assertSessionHasErrors(['code','email']);
    $this->put(route('employees.update', $employee), [...$this->person, 'active'=>false])->assertSessionHasNoErrors();
    $this->get('/employees?q=HR-09&status=inactive&department=Support')
        ->assertInertia(fn (Assert $page) => $page->has('employees.data',1));
    ($this->move)('in', 3)->assertSessionHasNoErrors();
    ($this->move)('out', 1, ['employee_id'=>$employee->id])->assertSessionHasErrors('employee_id');
    expect($this->item->refresh()->quantity)->toBe(3);
});

it('creates normalized SKUs and never accepts direct balance edits', function () {
    $data = ['name'=>'Cable','unit'=>'pcs','sku'=>'cab-01','reorder_at'=>3,'cost'=>'19.25','quantity'=>9];
    $this->post('/inventory',$data)->assertSessionHasNoErrors();
    $item = Item::where('sku','CAB-01')->firstOrFail();
    expect($item->cost_paisa)->toBe(1925)->and($item->quantity)->toBe(0);
    $this->post('/inventory',$data)->assertSessionHasErrors('sku');
    $this->put(route('inventory.update',$item),[...$data,'unit'=>'box'])->assertSessionHasErrors('sku');
    $this->put(route('inventory.update',$item),[...$data,'cost'=>'10.75'])->assertSessionHasNoErrors();
    expect($item->refresh()->quantity)->toBe(0)->and($item->cost_paisa)->toBe(1075);
});

it('rejects duplicate submissions, invalid quantities and stock underflow', function () {
    $extra = ['request_id'=>(string) Str::uuid()];
    ($this->move)('in',5,$extra)->assertSessionHasNoErrors();
    ($this->move)('in',5,$extra)->assertSessionHasErrors('request_id');
    foreach ([0, -1, 6, 1.5] as $amount) {
        ($this->move)('out',$amount)->assertSessionHasErrors('quantity');
    }
    expect($this->item->refresh()->quantity)->toBe(5);
    $this->assertDatabaseCount('stock_movements',1);
});

it('retains historical costs, recipient, actor and exact low-stock totals', function () {
    $person = Employee::create($this->person);
    ($this->move)('in',5)->assertSessionHasNoErrors();
    $this->item->update(['cost_paisa'=>6000]);
    ($this->move)('out',3,['employee_id'=>$person->id])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('stock_movements', ['direction'=>'out','balance'=>2,
        'employee_id'=>$person->id,'user_id'=>$this->manager->id]);
    $this->get('/inventory?stock=low')->assertInertia(fn (Assert $page) => $page->where('low',1));
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('overview.value',12000)
        ->where('overview.employees',1)->where('overview.low',1));
    $this->get('/reports')->assertInertia(fn (Assert $page) =>
        $page->where('amounts.in',25250)->where('amounts.out',18000));
    $this->actingAs($this->admin)->delete(route('user.destroy',$this->manager))->assertSessionHasErrors('account');
});

it('matches date and direction filters between the report and safe CSV export', function () {
    $this->travelTo(now()->setDate(2026,2,1)->startOfDay());
    ($this->move)('in',5,['reference'=>'OLD']);
    $this->travelTo(now()->addDay()->setTime(23,59,59));
    ($this->move)('out',2,['reference'=>'=DEMO']);
    $this->travelTo(now()->addSecond());
    ($this->move)('out',1,['reference'=>'NEW']);
    $filter = '?from=2026-02-02&to=2026-02-02&direction=out&item_id='.$this->item->id;
    $this->get('/reports'.$filter)->assertInertia(fn (Assert $page) => $page->where('entries.total',1));
    $csv = $this->get('/reports/export'.$filter)->assertDownload('stock-ledger.csv')->streamedContent();
    expect($csv)->toContain("'=DEMO")->toContain('101.00')->not->toContain('OLD')->not->toContain('NEW');
    $this->getJson('/reports?from=2026-03-01&to=2026-01-01')->assertUnprocessable();
});

it('exports current roster, stock and project summaries separately from ledger filters', function () {
    Employee::create($this->person);
    ($this->move)('in', 3);
    $project = Project::create(['name'=>'Office setup', 'status'=>'pending',
        'created_by'=>$this->manager->id, 'updated_by'=>$this->manager->id]);
    $project->tasks()->create(['name'=>'Install','status'=>'completed','priority'=>'low',
        'created_by'=>$this->manager->id,'updated_by'=>$this->manager->id,'assigned_user_id'=>$this->staff->id]);
    foreach (['employees'=>'HR-09', 'inventory'=>'151.50', 'projects'=>',1,1'] as $sheet => $needle) {
        $response = $this->get('/reports/export?sheet='.$sheet.'&direction=out');
        expect($response->assertDownload($sheet.'.csv')->streamedContent())->toContain($needle);
    }
    $this->getJson('/reports/export?sheet=other')->assertUnprocessable();
});

it('permits admins to create a verified manager account', function () {
    $this->actingAs($this->admin)->post(route('user.store'), [
        'name'=>'Demo Manager', 'email'=>'manager@example.test', 'role'=>'manager',
        'password'=>'Example!1234', 'password_confirmation'=>'Example!1234',
    ])->assertSessionHasNoErrors();
    $user = User::whereEmail('manager@example.test')->firstOrFail();
    expect($user->role)->toBe('manager')->and($user->hasVerifiedEmail())->toBeTrue();
    $this->actingAs($user)->get('/inventory')->assertOk();
});

it('blocks a manager from changing login roles via profile updates', function () {
    $this->patch('/profile', ['name'=>$this->manager->name, 'email'=>$this->manager->email, 'role'=>'admin']);
    expect($this->manager->fresh()->role)->toBe('manager');
});
