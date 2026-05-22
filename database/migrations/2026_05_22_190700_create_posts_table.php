<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source')->default('demo'); // demo | form | twitter
            $table->string('source_id')->nullable()->unique();
            $table->string('author_name')->default('Anonymous');
            $table->text('content');
            $table->timestamp('posted_at')->useCurrent();

            $table->enum('ai_signal', ['buyer', 'seller', 'noise', 'unclassified'])->default('unclassified');
            $table->unsignedInteger('ai_budget_min')->nullable();
            $table->unsignedInteger('ai_budget_max')->nullable();
            $table->json('ai_locations')->nullable();
            $table->enum('ai_unit_type', ['studio', '1br', '2br', '3br', 'other'])->nullable();
            $table->enum('ai_urgency', ['high', 'medium', 'low'])->nullable();
            $table->unsignedTinyInteger('ai_score')->default(0);
            $table->text('ai_profile')->nullable();
            $table->timestamp('ai_classified_at')->nullable();

            $table->boolean('is_demo')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
