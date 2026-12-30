<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('employee');
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('department')->index();
            $table->string('position');
            $table->date('joined_on');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('name');
            $table->string('unit', 20);
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('reorder_at');
            $table->unsignedBigInteger('cost_paisa');
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('employee_id')->nullable()->constrained();
            $table->string('direction', 8);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('balance');
            $table->unsignedBigInteger('cost_paisa');
            $table->string('reference');
            $table->uuid('request_id')->unique();
            $table->timestamps();
            $table->index(['item_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('items');
        Schema::dropIfExists('employees');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
