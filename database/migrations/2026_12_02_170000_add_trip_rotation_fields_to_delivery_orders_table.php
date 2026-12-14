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
            $table->dateTime('do_at')->nullable()->after('do_time')->index();
            $table->unsignedInteger('trip_no')->default(1)->after('load_sequence');
            $table->unsignedInteger('rotation_no')->default(1)->after('trip_no');
            $table->decimal('hours_since_last_do', 8, 2)->nullable()->after('rotation_no');
            $table->dateTime('rotation_started_at')->nullable()->after('hours_since_last_do');
            $table->dateTime('rotation_expires_at')->nullable()->after('rotation_started_at');
        });

        // Backfill do_at for any existing rows
        if (Schema::hasTable('delivery_orders')) {
            DB::table('delivery_orders')->orderBy('id')->each(function ($row) {
                $doAt = trim((string) $row->do_date).' '.trim((string) ($row->do_time ?: '00:00:00'));
                DB::table('delivery_orders')->where('id', $row->id)->update([
                    'do_at' => $doAt,
                    'rotation_started_at' => $doAt,
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropColumn([
                'do_at',
                'trip_no',
                'rotation_no',
                'hours_since_last_do',
                'rotation_started_at',
                'rotation_expires_at',
            ]);
        });
    }
};
