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
        Schema::table('units', function (Blueprint $table) {
            $table->string('owner_name')->nullable()->after('status');
            $table->string('owner_email')->nullable()->after('owner_name');
            $table->string('owner_phone')->nullable()->after('owner_email');
            $table->text('owner_address')->nullable()->after('owner_phone');
            $table->string('co_owner_name')->nullable()->after('owner_address');
            $table->string('contract_number')->nullable()->after('co_owner_name');
            $table->date('contract_date')->nullable()->after('contract_number');
            $table->date('turnover_date')->nullable()->after('contract_date');
            $table->text('contract_notes')->nullable()->after('turnover_date');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn([
                'owner_name', 'owner_email', 'owner_phone', 'owner_address',
                'co_owner_name', 'contract_number', 'contract_date', 'turnover_date',
                'contract_notes',
            ]);
        });
    }
};
