<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('client_name');
            $table->string('project_name');
            $table->enum('unit_type', ['studio', '1br', '2br', '3br', 'other']);
            $table->unsignedInteger('units_sold');
            $table->decimal('tcp_per_unit', 15, 2);
            $table->decimal('commission_rate', 5, 4);
            $table->decimal('incentive_per_unit', 15, 2)->default(0);
            $table->decimal('commission_amount', 15, 2);
            $table->decimal('grand_total', 15, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
