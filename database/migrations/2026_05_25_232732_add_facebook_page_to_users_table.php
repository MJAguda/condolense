<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('facebook_page_id')->nullable()->after('telegram_id');
            $table->string('facebook_page_name')->nullable()->after('facebook_page_id');
            $table->text('facebook_page_access_token')->nullable()->after('facebook_page_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['facebook_page_id', 'facebook_page_name', 'facebook_page_access_token']);
        });
    }
};
