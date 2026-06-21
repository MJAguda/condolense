<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->enum('temperature', ['cold', 'warm', 'hot'])->nullable()->after('status');
            $table->string('follow_up_note')->nullable()->after('follow_up_at');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropColumn(['temperature', 'follow_up_note']);
        });
    }
};
