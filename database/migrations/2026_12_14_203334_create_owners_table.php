<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('mobile', 15)->nullable();
            $table->string('address', 255)->nullable();
            $table->decimal('credit_limit', 12, 2)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'name']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('type')->constrained('owners')->nullOnDelete();
        });

        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->foreignId('owner_id')->nullable()->after('vehicle_type')->constrained('owners')->nullOnDelete();
        });

        $this->backfillExistingOwners();
    }

    public function down(): void
    {
        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_id');
        });

        Schema::dropIfExists('owners');
    }

    private function backfillExistingOwners(): void
    {
        $vehicles = DB::table('vehicles')
            ->whereNotNull('owner_name')
            ->where('owner_name', '!=', '')
            ->orderBy('id')
            ->get(['id', 'company_id', 'owner_name', 'mobile', 'address', 'created_by']);

        $ownerCache = [];

        foreach ($vehicles as $vehicle) {
            $trimmedName = trim((string) $vehicle->owner_name);
            if ($trimmedName === '') {
                continue;
            }

            $key = ($vehicle->company_id ?? 'null').'|'.mb_strtolower($trimmedName);
            if (! isset($ownerCache[$key])) {
                $ownerCache[$key] = DB::table('owners')->insertGetId([
                    'company_id' => $vehicle->company_id,
                    'name' => $trimmedName,
                    'mobile' => $vehicle->mobile ?: null,
                    'address' => $vehicle->address ?: null,
                    'is_active' => true,
                    'created_by' => $vehicle->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('vehicles')
                ->where('id', $vehicle->id)
                ->update(['owner_id' => $ownerCache[$key]]);
        }

        $dos = DB::table('delivery_orders')
            ->whereNull('owner_id')
            ->get(['id', 'company_id', 'vehicle_id', 'owner_name']);

        foreach ($dos as $do) {
            $vehicleOwnerId = DB::table('vehicles')->where('id', $do->vehicle_id)->value('owner_id');
            if ($vehicleOwnerId !== null) {
                DB::table('delivery_orders')->where('id', $do->id)->update(['owner_id' => $vehicleOwnerId]);

                continue;
            }

            $trimmedName = trim((string) ($do->owner_name ?? ''));
            if ($trimmedName === '') {
                continue;
            }

            $key = ($do->company_id ?? 'null').'|'.mb_strtolower($trimmedName);
            if (! isset($ownerCache[$key])) {
                $ownerCache[$key] = DB::table('owners')->insertGetId([
                    'company_id' => $do->company_id,
                    'name' => $trimmedName,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('delivery_orders')->where('id', $do->id)->update(['owner_id' => $ownerCache[$key]]);
        }
    }
};
