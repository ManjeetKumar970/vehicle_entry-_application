<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('billing_mode', 20)->default('standard')->after('opening_balance');
            $table->unsignedInteger('prepaid_trips_total')->default(0)->after('billing_mode');
            $table->unsignedInteger('prepaid_trips_used')->default(0)->after('prepaid_trips_total');
            $table->decimal('prepaid_contract_amount', 12, 2)->nullable()->after('prepaid_trips_used');
            $table->decimal('prepaid_contract_paid', 12, 2)->nullable()->after('prepaid_contract_amount');
            $table->date('prepaid_valid_until')->nullable()->after('prepaid_contract_paid');
            $table->string('prepaid_notes', 255)->nullable()->after('prepaid_valid_until');
        });

        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->boolean('is_prepaid_trip')->default(false)->after('rotation_expires_at');
            $table->unsignedInteger('prepaid_trip_index')->nullable()->after('is_prepaid_trip');
            $table->unsignedInteger('prepaid_trips_remaining')->nullable()->after('prepaid_trip_index');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropColumn(['is_prepaid_trip', 'prepaid_trip_index', 'prepaid_trips_remaining']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn([
                'billing_mode',
                'prepaid_trips_total',
                'prepaid_trips_used',
                'prepaid_contract_amount',
                'prepaid_contract_paid',
                'prepaid_valid_until',
                'prepaid_notes',
            ]);
        });
    }
};
