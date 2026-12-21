<?php

use App\Features\Account\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated user can follow another user', function () {
    $follower = User::factory()->create();
    $followed = User::factory()->create();
    $this->actingAs($follower, 'sanctum');
    $response = $this->postJson("/api/v1/users/{$followed->id}/follow");
    $response->assertStatus(200);
    $this->assertDatabaseHas('follows', [
        'followed_id' => $followed->id,
        'follower_id' => $follower->id,
    ]);
});
test('user cannot follow himself', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'sanctum');
    $response = $this->postJson("/api/v1/users/{$user->id}/follow");
    $response->assertStatus(422);
});
test('guest cannot follow another user', function () {
    $user = User::factory()->create();
    $response = $this->postJson("/api/v1/users/{$user->id}/follow");
    $response->assertUnauthorized();
});
test('user cannot follow the same user twice', function () {
    $follower = User::factory()->create();
    $followed = User::factory()->create();
    $this->actingAs($follower, 'sanctum');
    $response = $this->postJson("/api/v1/users/{$followed->id}/follow");
    $response = $this->postJson("/api/v1/users/{$followed->id}/follow");
    $this->assertDatabaseCount('follows', 1);
});
test('authenticated user can unfollow another user', function () {
    $follower = User::factory()->create();
    $followed = User::factory()->create();
    $follower->following()->attach($followed->id);
    $this->actingAs($follower, 'sanctum');
    $response = $this->deleteJson("/api/v1/users/{$followed->id}/follow");
    $response->assertOk();
    $this->assertDatabaseMissing('follows', [
        'followed_id' => $followed->id,
        'follower_id' => $follower->id,
    ]);
});
