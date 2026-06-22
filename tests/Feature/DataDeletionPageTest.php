<?php

use App\Models\User;

test('data deletion page is publicly accessible as guest', function () {
    $this->get(route('data-deletion'))->assertOk();
});

test('data deletion page is accessible when authenticated', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('data-deletion'))
        ->assertOk();
});
