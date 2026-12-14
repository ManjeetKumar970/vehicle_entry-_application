<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('do_no', 40)->unique();
            $table->date('do_date')->index();
            $table->time('do_time');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->string('vehicle_code', 20);
            $table->string('vehicle_number', 30);
            $table->unsignedSmallInteger('tyre');
            $table->string('vehicle_type', 30)->nullable();
            $table->string('owner_name', 120)->nullable();
            $table->string('driver_name', 120)->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('load_class', 20);
            $table->unsignedInteger('load_sequence')->default(1);
            $table->decimal('amount', 12, 2);
            $table->string('payment_mode', 20)->index();
            $table->decimal('received_amount', 12, 2)->default(0);
            $table->string('loading_place', 150)->nullable();
            $table->string('party_name', 150)->nullable();
            $table->string('material', 100)->nullable();
            $table->decimal('quantity', 12, 2)->nullable();
            $table->string('unit', 30)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->boolean('amount_overridden')->default(false);
            $table->string('override_reason', 255)->nullable();
            $table->string('idempotency_key', 80)->nullable()->unique();
            $table->unsignedBigInteger('site_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'do_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_orders');
    }
};
