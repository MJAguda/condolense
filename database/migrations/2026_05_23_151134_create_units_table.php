<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('unit_type'); // studio, 1br, 2br, 3br, other
            $table->decimal('floor_area', 8, 2);
            $table->unsignedSmallInteger('floor_number')->nullable();
            $table->string('building')->nullable();
            $table->string('unit_number')->nullable();
            $table->decimal('total_contract_price', 12, 2);
            $table->text('payment_scheme')->nullable();
            $table->decimal('monthly_amortization', 12, 2)->nullable();
            $table->decimal('downpayment', 12, 2)->nullable();
            $table->string('downpayment_terms')->nullable();
            $table->string('status')->default('available'); // available, reserved, sold
            $table->text('raw_text')->nullable(); // original pasted text
            $table->boolean('ai_extracted')->default(false);
            $table->boolean('ai_approved')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
