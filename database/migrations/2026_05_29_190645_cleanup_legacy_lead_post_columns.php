<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Run this migration only after verifying the refactor is stable in production.
// Drops the legacy post_id on leads and read_at on posts.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('post_id');
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('read_at');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->foreignId('post_id')->nullable()->constrained()->cascadeOnDelete();
        });

        Schema::table('posts', function (Blueprint $table): void {
            $table->timestamp('read_at')->nullable();
        });
    }
};
