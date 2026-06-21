<?php

use App\Models\User;

test('privacy page is publicly accessible as guest', function () {
    $this->get(route('privacy'))->assertOk();
});

test('privacy page is accessible when authenticated', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('privacy'))
        ->assertOk();
});
