<?php

use App\Models\User;

test('profile page requires authentication', fn () => $this->get(route('profile'))->assertRedirect(route('login')));

test('authenticated user can view profile', fn () => $this->actingAs(User::factory()->create())->get(route('profile'))->assertOk()
);
