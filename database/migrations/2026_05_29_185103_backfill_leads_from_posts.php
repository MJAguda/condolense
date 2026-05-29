<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $leads = DB::table('leads')
                ->join('posts', 'posts.id', '=', 'leads.post_id')
                ->select('leads.id', 'posts.source', 'posts.author_name', 'posts.read_at', 'posts.id as post_id')
                ->get();

            foreach ($leads as $lead) {
                DB::table('leads')->where('id', $lead->id)->update([
                    'contact_key' => $lead->source.':'.$lead->author_name,
                    'source' => $lead->source,
                    'author_name' => $lead->author_name,
                    'read_at' => $lead->read_at,
                ]);

                DB::table('posts')->where('id', $lead->post_id)->update([
                    'lead_id' => $lead->id,
                ]);
            }
        } else {
            DB::statement("
                UPDATE leads
                JOIN posts ON posts.id = leads.post_id
                SET
                    leads.contact_key = CONCAT(posts.source, ':', posts.author_name),
                    leads.source      = posts.source,
                    leads.author_name = posts.author_name,
                    leads.read_at     = posts.read_at
                WHERE leads.contact_key IS NULL OR leads.contact_key = ''
            ");

            DB::statement('
                UPDATE posts
                JOIN leads ON leads.post_id = posts.id
                SET posts.lead_id = leads.id
                WHERE posts.lead_id IS NULL
            ');
        }

        Schema::table('leads', function (Blueprint $table): void {
            $table->string('contact_key')->nullable(false)->default('')->change();
            $table->string('source')->nullable(false)->default('')->change();
            $table->string('author_name')->nullable(false)->default('Anonymous')->change();
            $table->unique(['user_id', 'contact_key']);
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropUnique(['user_id', 'contact_key']);
            $table->string('contact_key')->nullable()->default(null)->change();
            $table->string('source')->nullable()->default(null)->change();
            $table->string('author_name')->nullable()->default(null)->change();
        });
    }
};
