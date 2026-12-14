<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->decimal('cash_amount', 12, 2)->default(0)->after('payment_mode');
            $table->decimal('online_amount', 12, 2)->default(0)->after('cash_amount');
            $table->string('online_reference', 100)->nullable()->after('online_amount');
        });

        DB::table('delivery_orders')
            ->where('received_amount', '>', 0)
            ->update(['cash_amount' => DB::raw('received_amount')]);
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropColumn(['cash_amount', 'online_amount', 'online_reference']);
        });
    }
};
