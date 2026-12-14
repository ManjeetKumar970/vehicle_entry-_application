<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('expense_no', 40)->unique();
            $table->date('expense_date')->index();
            $table->foreignId('category_id')->constrained('expense_categories');
            $table->decimal('amount', 12, 2);
            $table->string('mode', 20)->index();
            $table->string('vendor', 150)->nullable();
            $table->string('spent_by', 120)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('delivery_order_id')->nullable()->constrained('delivery_orders')->nullOnDelete();
            $table->string('bill_no', 80)->nullable();
            $table->text('note')->nullable();
            $table->string('attachment_path')->nullable();
            $table->unsignedBigInteger('site_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('day_locks', function (Blueprint $table) {
            $table->id();
            $table->date('lock_date')->unique();
            $table->unsignedBigInteger('site_id')->nullable()->index();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at');
            $table->string('note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_locks');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};
