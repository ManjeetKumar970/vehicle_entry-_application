<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('number', 30)->unique();
            $table->unsignedSmallInteger('tyre');
            $table->string('type', 30)->nullable();
            $table->string('owner_name', 120)->nullable();
            $table->string('driver_name', 120)->nullable();
            $table->string('mobile', 15)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->decimal('credit_limit', 12, 2)->nullable();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->unsignedBigInteger('site_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('type', 30);
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->date('expiry_date')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_documents');
        Schema::dropIfExists('vehicles');
    }
};
