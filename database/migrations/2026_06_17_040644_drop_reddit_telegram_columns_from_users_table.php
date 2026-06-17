<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'reddit_username',
                'reddit_access_token',
                'reddit_refresh_token',
                'reddit_token_expires_at',
                'telegram_id',
                'telegram_username',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('reddit_username')->nullable();
            $table->string('reddit_access_token')->nullable();
            $table->string('reddit_refresh_token')->nullable();
            $table->timestamp('reddit_token_expires_at')->nullable();
            $table->string('telegram_id')->nullable();
            $table->string('telegram_username')->nullable();
        });
    }
};
