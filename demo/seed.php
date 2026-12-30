<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (DB::connection()->getDatabaseName() !== '/tmp/meridian-template.sqlite' || DB::table('users')->exists()) {
    throw new RuntimeException('Expected an empty demo database.');
}
$stamp = ['created_at' => now(), 'updated_at' => now()];
foreach (['admin' => 'Avery Chen', 'manager' => 'Sam Karim', 'employee' => 'Maya Roy'] as $role => $name) {
    DB::table('users')->insert($stamp + compact('name', 'role') + [
        'email' => "$role@example.test", 'password' => bcrypt(Str::random(48)), 'email_verified_at' => now(),
    ]);
}
foreach (['Maya Roy', 'Noor Ali', 'Kai Lee', 'Elena Das'] as $i => $name) {
    DB::table('employees')->insert($stamp + [
        'name' => $name, 'code' => 'OPS-10'.$i, 'email' => "staff$i@example.test",
        'department' => ['Engineering', 'Operations', 'Design', 'Operations'][$i],
        'position' => ['Developer', 'Coordinator', 'Designer', 'Technician'][$i],
        'joined_on' => today()->subMonths($i + 1),
    ]);
}
$work = $stamp + ['created_by' => 1, 'updated_by' => 2];
foreach (['Dhaka office rollout', 'Customer portal', 'Quarterly stock count'] as $i => $name) {
    DB::table('projects')->insert($work + [
        'name' => $name, 'due_date' => today()->addDays($i + 4),
        'status' => ['in_progress', 'pending', 'completed'][$i],
    ]);
}
foreach (['Configure monitors', 'Review deployment notes', 'Check network ports', 'Count peripherals',
          'Approve desk layout', 'Run accessibility checks', 'Publish stock report', 'Order cables'] as $i => $name) {
    DB::table('tasks')->insert($work + [
        'name' => $name, 'assigned_user_id' => [3, 1, 2, 3, 1, 3, 2, 1][$i],
        'project_id' => [1, 2, 1, 3, 1, 2, 3, 1][$i],
        'priority' => ['high', 'medium', 'low'][$i % 3],
        'due_date' => today()->addDays($i + 1)->toDateString(),
        'status' => ['in_progress', 'pending', 'in_progress', 'completed', 'completed', 'pending', 'completed', 'in_progress'][$i],
    ]);
}
foreach (['USB-C dock', 'Webcam', 'Monitor', 'Ethernet cable'] as $i => $name) {
    $cost = [450000, 150025, 1875000, 35000][$i];
    $qty = [7, 2, 4, 18][$i];
    $id = DB::table('items')->insertGetId($stamp + [
        'sku' => 'IT-20'.$i, 'name' => $name, 'unit' => 'pcs', 'quantity' => $qty,
        'reorder_at' => 3, 'cost_paisa' => $cost,
    ]);
    foreach (['in', 'out'] as $direction) {
        $incoming = $direction === 'in';
        DB::table('stock_movements')->insert($stamp + compact('direction') + [
            'item_id' => $id, 'user_id' => 2, 'employee_id' => $incoming ? null : $id,
            'quantity' => $incoming ? $qty + 3 : 3, 'balance' => $incoming ? $qty + 3 : $qty,
            'cost_paisa' => $cost, 'reference' => ($incoming ? 'PO-' : 'Desk setup ').$id,
            'request_id' => Str::uuid()->toString(),
        ]);
    }
}
