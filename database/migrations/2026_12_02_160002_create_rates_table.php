<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tyre');
            $table->decimal('first_load_rate', 12, 2);
            $table->decimal('second_load_rate', 12, 2);
            $table->date('effective_from');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tyre', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
