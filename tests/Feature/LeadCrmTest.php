<?php

use App\Models\Lead;
use App\Models\Post;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
});

// ── Temperature ───────────────────────────────────────────────────────────────

test('updateTemperature sets temperature on lead', function () {
    $lead = Lead::factory()->create(['user_id' => $this->user->id]);
    $post = Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $lead->id]);

    $this->actingAs($this->user);

    Livewire::test('lead-card', ['lead' => $lead])
        ->call('updateTemperature', 'hot');

    expect($lead->fresh()->temperature)->toBe('hot');
});

test('updateTemperature clears temperature when empty string', function () {
    $lead = Lead::factory()->hot()->create(['user_id' => $this->user->id]);
    $post = Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $lead->id]);

    $this->actingAs($this->user);

    Livewire::test('lead-card', ['lead' => $lead])
        ->call('updateTemperature', '');

    expect($lead->fresh()->temperature)->toBeNull();
});

test('updateTemperature rejects invalid values', function () {
    $lead = Lead::factory()->create(['user_id' => $this->user->id]);
    $post = Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $lead->id]);

    $this->actingAs($this->user);

    Livewire::test('lead-card', ['lead' => $lead])
        ->call('updateTemperature', 'scalding');

    expect($lead->fresh()->temperature)->toBeNull();
});

// ── Follow-up scheduling ──────────────────────────────────────────────────────

test('saveFollowUp persists date and note', function () {
    $lead = Lead::factory()->create(['user_id' => $this->user->id]);
    $post = Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $lead->id]);

    $this->actingAs($this->user);

    Livewire::test('lead-card', ['lead' => $lead])
        ->set('followUpAt', '2035-01-15')
        ->set('followUpNote', 'Call to confirm viewing')
        ->call('saveFollowUp');

    $lead->refresh();
    expect($lead->follow_up_at->toDateString())->toBe('2035-01-15')
        ->and($lead->follow_up_note)->toBe('Call to confirm viewing');
});

test('saveFollowUp clears date and note when empty', function () {
    $lead = Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => now()->addDays(3),
        'follow_up_note' => 'Old note',
    ]);
    $post = Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $lead->id]);

    $this->actingAs($this->user);

    Livewire::test('lead-card', ['lead' => $lead])
        ->set('followUpAt', '')
        ->set('followUpNote', '')
        ->call('saveFollowUp');

    $lead->refresh();
    expect($lead->follow_up_at)->toBeNull()
        ->and($lead->follow_up_note)->toBeNull();
});

// ── Inbox tab filtering ────────────────────────────────────────────────────────

test('hot tab shows only hot leads', function () {
    $hot = Lead::factory()->hot()->create(['user_id' => $this->user->id]);
    $cold = Lead::factory()->cold()->create(['user_id' => $this->user->id]);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $hot->id]);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $cold->id]);

    $this->actingAs($this->user);

    $component = Livewire::test('lead-inbox')->set('tab', 'hot');

    $ids = $component->get('leads')->pluck('id')->toArray();
    expect($ids)->toContain($hot->id)->not->toContain($cold->id);
});

test('overdue tab shows leads with past follow_up_at', function () {
    $overdue = Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => Carbon::yesterday(),
    ]);
    $future = Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => Carbon::tomorrow(),
    ]);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $overdue->id]);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $future->id]);

    $this->actingAs($this->user);

    $component = Livewire::test('lead-inbox')->set('tab', 'overdue');

    $ids = $component->get('leads')->pluck('id')->toArray();
    expect($ids)->toContain($overdue->id)->not->toContain($future->id);
});

test('due_today tab shows leads with today follow_up_at', function () {
    $today = Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => Carbon::now(),
    ]);
    $tomorrow = Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => Carbon::tomorrow(),
    ]);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $today->id]);
    Post::factory()->buyer()->create(['user_id' => $this->user->id, 'lead_id' => $tomorrow->id]);

    $this->actingAs($this->user);

    $component = Livewire::test('lead-inbox')->set('tab', 'due_today');

    $ids = $component->get('leads')->pluck('id')->toArray();
    expect($ids)->toContain($today->id)->not->toContain($tomorrow->id);
});

// ── Stat chips ────────────────────────────────────────────────────────────────

test('stats returns correct total hot and overdue counts', function () {
    Lead::factory()->hot()->count(2)->create(['user_id' => $this->user->id]);
    Lead::factory()->warm()->count(1)->create(['user_id' => $this->user->id]);
    Lead::factory()->create([
        'user_id' => $this->user->id,
        'follow_up_at' => Carbon::yesterday(),
    ]);

    $this->actingAs($this->user);

    $component = Livewire::test('lead-inbox');
    $stats = $component->get('stats');

    expect($stats['total'])->toBe(4)
        ->and($stats['hot'])->toBe(2)
        ->and($stats['overdue'])->toBe(1);
});
