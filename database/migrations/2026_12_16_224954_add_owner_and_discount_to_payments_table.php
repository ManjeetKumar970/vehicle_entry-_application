<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['vehicle_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('vehicle_id')->nullable()->change();
            $table->foreignId('owner_id')->nullable()->after('vehicle_id')->constrained('owners')->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0)->after('amount');

            $table->foreign('vehicle_id')->references('id')->on('vehicles')->nullOnDelete();
        });

        $payments = DB::table('payments')->whereNull('owner_id')->whereNotNull('vehicle_id')->get(['id', 'vehicle_id']);
        foreach ($payments as $p) {
            $ownerId = DB::table('vehicles')->where('id', $p->vehicle_id)->value('owner_id');
            if ($ownerId !== null) {
                DB::table('payments')->where('id', $p->id)->update(['owner_id' => $ownerId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
            $table->dropColumn('discount_amount');
        });
    }
};
