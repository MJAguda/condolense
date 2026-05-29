<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->string('contact_key')->nullable()->after('user_id');
            $table->string('source')->nullable()->after('contact_key');
            $table->string('author_name')->nullable()->after('source');
            $table->timestamp('read_at')->nullable()->after('author_name');
            $table->timestamp('drafted_at')->nullable()->after('read_at');
            $table->index('read_at');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['read_at']);
            $table->dropColumn(['contact_key', 'source', 'author_name', 'read_at', 'drafted_at']);
        });
    }
};
