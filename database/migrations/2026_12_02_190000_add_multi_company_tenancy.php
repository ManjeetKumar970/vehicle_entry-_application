<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('address', 255)->nullable();
            $table->string('gstin', 30)->nullable();
            $table->string('pan', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('do_rotation_hours')->default(24);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->nullOnDelete();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('settings_key_unique');
            $table->unique(['company_id', 'key']);
        });

        Schema::table('number_sequences', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('number_sequences_name_period_unique');
            $table->unique(['company_id', 'name', 'period']);
        });

        Schema::table('rates', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->index(['company_id', 'tyre', 'effective_from']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('vehicles_code_unique');
            $table->dropUnique('vehicles_number_unique');
            $table->unique(['company_id', 'code']);
            $table->unique(['company_id', 'number']);
        });

        Schema::table('delivery_orders', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('delivery_orders_do_no_unique');
            $table->dropUnique('delivery_orders_idempotency_key_unique');
            $table->unique(['company_id', 'do_no']);
            $table->unique(['company_id', 'idempotency_key']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('payments_receipt_no_unique');
            $table->unique(['company_id', 'receipt_no']);
        });

        Schema::table('expense_categories', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('expense_categories_name_unique');
            $table->unique(['company_id', 'name']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('expenses_expense_no_unique');
            $table->unique(['company_id', 'expense_no']);
        });

        Schema::table('day_locks', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            $table->dropUnique('day_locks_lock_date_unique');
            $table->unique(['company_id', 'lock_date']);
        });

        Schema::table('activity_log', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->after('id')->index();
        });

        // Create default primary company for existing P.K. CONSTRUCTION data if any operational rows exist.
        $hasExistingData = DB::table('rates')->exists()
            || DB::table('vehicles')->exists()
            || DB::table('settings')->exists()
            || DB::table('expense_categories')->exists();

        if ($hasExistingData) {
            $defaultCompanyId = DB::table('companies')->insertGetId([
                'code' => 'CMP001',
                'name' => 'M/s P.K. CONSTRUCTION',
                'address' => 'Mauza-Pirmohammadpur (Fatuha), Ganga Ghat, Ghaat No.-24F, Vaishali, Bihar',
                'is_active' => true,
                'do_rotation_hours' => 24,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ([
                'settings',
                'number_sequences',
                'rates',
                'vehicles',
                'delivery_orders',
                'payments',
                'expense_categories',
                'expenses',
                'day_locks',
                'activity_log',
            ] as $table) {
                DB::table($table)->whereNull('company_id')->update(['company_id' => $defaultCompanyId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('activity_log', fn (Blueprint $t) => $t->dropColumn('company_id'));
        Schema::table('day_locks', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'lock_date']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('lock_date');
        });
        Schema::table('expenses', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'expense_no']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('expense_no');
        });
        Schema::table('expense_categories', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'name']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('name');
        });
        Schema::table('payments', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'receipt_no']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('receipt_no');
        });
        Schema::table('delivery_orders', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'do_no']);
            $t->dropUnique(['company_id', 'idempotency_key']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('do_no');
            $t->unique('idempotency_key');
        });
        Schema::table('vehicles', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'code']);
            $t->dropUnique(['company_id', 'number']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('code');
            $t->unique('number');
        });
        Schema::table('rates', function (Blueprint $t) {
            $t->dropIndex(['company_id', 'tyre', 'effective_from']);
            $t->dropConstrainedForeignId('company_id');
        });
        Schema::table('number_sequences', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'name', 'period']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique(['name', 'period']);
        });
        Schema::table('settings', function (Blueprint $t) {
            $t->dropUnique(['company_id', 'key']);
            $t->dropConstrainedForeignId('company_id');
            $t->unique('key');
        });
        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('company_id'));
        Schema::dropIfExists('companies');
    }
};
