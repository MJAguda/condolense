<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messenger_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('facebook_thread_id');
            $table->string('facebook_message_id')->unique();
            $table->string('sender_name');
            $table->string('sender_id');
            $table->text('message');
            $table->timestamp('received_at');
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->text('ai_reply')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messenger_threads');
    }
};
