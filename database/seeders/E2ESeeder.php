<?php

namespace Database\Seeders;

use App\Models\Lead;
use App\Models\Post;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class E2ESeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'E2E Agent',
            'email' => 'e2e@condolense.com',
            'password' => Hash::make('password'),
        ]);

        $buyerPost = Post::factory()->buyer()->for($user)->create([
            'author_name' => 'SearchableUser',
            'content' => 'Looking for a 2BR condo in BGC, budget 5M-8M. Moving in by Q1 2026.',
            'ai_locations' => ['BGC'],
            'ai_unit_type' => '2br',
            'ai_score' => 85,
        ]);

        $lead = Lead::factory()->for($user)->create([
            'contact_key' => 'facebook:'.$buyerPost->author_name,
            'source' => 'facebook',
            'author_name' => $buyerPost->author_name,
            'status' => 'new',
            'drafted_message' => 'Hi! I saw your comment about looking for a 2BR in BGC. I have a great unit that fits your budget — let me share the details!',
            'read_at' => null,
        ]);

        // Link post → lead so whereHas('posts') and latestPost() work
        $buyerPost->update(['lead_id' => $lead->id]);

        // Ortigas lead — isolated for badge-on-status-change E2E test
        $ortigasPost = Post::factory()->buyer()->for($user)->create([
            'content' => 'Looking for a 3BR in Ortigas, budget 12M. Can close by Q2 2026.',
            'ai_locations' => ['Ortigas'],
            'ai_unit_type' => '3br',
            'ai_score' => 72,
        ]);
        $ortigasLead = Lead::factory()->for($user)->create([
            'contact_key' => 'facebook:ortigas_badge_'.$ortigasPost->author_name,
            'source' => 'facebook',
            'author_name' => $ortigasPost->author_name,
            'status' => 'new',
            'drafted_message' => 'Hi! I have a great 3BR in Ortigas that fits your budget.',
            'read_at' => null,
        ]);
        $ortigasPost->update(['lead_id' => $ortigasLead->id]);

        // Mandaluyong lead — isolated for badge-on-draft E2E test (no drafted_message → shows "Draft Outreach")
        $mdalPost = Post::factory()->buyer()->for($user)->create([
            'content' => 'Interested in a studio or 1BR near Mandaluyong, budget 6M.',
            'ai_locations' => ['Mandaluyong'],
            'ai_unit_type' => '1br',
            'ai_score' => 68,
        ]);
        $mdalLead = Lead::factory()->for($user)->create([
            'contact_key' => 'facebook:mdal_badge_'.$mdalPost->author_name,
            'source' => 'facebook',
            'author_name' => $mdalPost->author_name,
            'status' => 'new',
            'drafted_message' => null,
            'read_at' => null,
        ]);
        $mdalPost->update(['lead_id' => $mdalLead->id]);

        Post::factory()->buyer()->for($user)->create([
            'content' => 'Need a studio or 1BR in Makati CBD, budget 4M. Ready to buy.',
            'ai_locations' => ['Makati'],
            'ai_unit_type' => '1br',
            'ai_score' => 78,
        ]);

        $project = Project::factory()->for($user)->create([
            'name' => 'BGC Tower E2E',
            'developer' => 'Acme Realty',
            'location' => 'BGC, Taguig',
        ]);

        Unit::factory()->for($project)->create([
            'unit_type' => '2br',
            'floor_area' => 65.5,
            'floor_number' => 12,
            'building' => null,
            'unit_number' => '12A',
            'total_contract_price' => 8500000,
            'status' => 'available',
        ]);

        Unit::factory()->for($project)->create([
            'unit_type' => '1br',
            'floor_area' => 42.0,
            'floor_number' => 8,
            'building' => null,
            'unit_number' => '8C',
            'total_contract_price' => 5200000,
            'status' => 'available',
        ]);
    }
}
