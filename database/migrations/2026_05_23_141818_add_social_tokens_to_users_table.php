<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('reddit_access_token')->nullable()->after('reddit_username');
            $table->text('reddit_refresh_token')->nullable()->after('reddit_access_token');
            $table->timestamp('reddit_token_expires_at')->nullable()->after('reddit_refresh_token');
            $table->unsignedBigInteger('telegram_id')->nullable()->after('telegram_username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['reddit_access_token', 'reddit_refresh_token', 'reddit_token_expires_at', 'telegram_id']);
        });
    }
};
