<?php

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    config(['portfolio.owner_email' => 'owner@example.com']);

    $user = User::factory()->create(['email' => 'owner@example.com']);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});
