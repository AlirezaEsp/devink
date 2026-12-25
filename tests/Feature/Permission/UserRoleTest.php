<?php

use App\Features\Account\Models\User;
use App\Features\Category\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);
test('admin can change user role to author', function () {
    Permission::findOrCreate('manage users', 'web');
    $adminRole = Role::findOrCreate('admin', 'web');
    Role::findOrCreate('author', 'web');
    Role::findOrCreate('user', 'web');
    $adminRole->givePermissionTo('manage users');
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $user = User::factory()->create();
    $user->assignRole('user');
    $response = $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/v1/accounts/users/{$user->id}/role", [
            'role' => 'author',
        ]);
    $response->assertOk()
        ->assertJson([
            'message' => 'User role updated successfully.',
            'user' => [
                'id' => $user->id,
                'roles' => ['author'],
            ],
        ]);

    expect($user->fresh()->hasRole('author'))->toBeTrue()
        ->and($user->fresh()->hasRole('user'))->toBeFalse();

});
test('admin cannot change their own role', function () {
    Permission::findOrCreate('manage users', 'web');
    $adminRole = Role::findOrCreate('admin', 'web');
    $adminRole->givePermissionTo('manage users');
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $response = $this->actingAs($admin, 'sanctum')
        ->patchJson("/api/v1/accounts/users/{$admin->id}/role", [
            'role' => 'author',
        ]);
    $response->assertForbidden();
    expect($admin->fresh()->hasRole('admin'))->toBeTrue();
});
test('normal user cannot change another user role', function () {
    Permission::findOrCreate('manage users', 'web');
    Role::findOrCreate('user', 'web');
    Role::findOrCreate('author', 'web');

    $normalUser = User::factory()->create();
    $normalUser->assignRole('user');

    $targetUser = User::factory()->create();
    $targetUser->assignRole('user');

    $response = $this->actingAs($normalUser, 'sanctum')
        ->patchJson("/api/v1/accounts/users/{$targetUser->id}/role", [
            'role' => 'author',
        ]);

    $response->assertForbidden();

    expect($targetUser->fresh()->hasRole('user'))->toBeTrue()
        ->and($targetUser->fresh()->hasRole('author'))->toBeFalse();
});
test('normal user cannot create an article', function () {
    Role::findOrCreate('user', 'web');

    $user = User::factory()->create();
    $user->assignRole('user');

    $category = Category::factory()->create();

    $response = $this->actingAs($user, 'sanctum')
        ->postJson('/api/v1/articles', [
            'title' => 'Test Article',
            'slug' => 'test-article',
            'category_id' => $category->id,
            'body' => 'This is a test article.',
        ]);

    $response->assertForbidden();
});
test('author can create an article', function () {
    Permission::findOrCreate('create articles', 'web');
    $authorRole = Role::findOrCreate('author', 'web');
    $authorRole->givePermissionTo('create articles');
    $author = User::factory()->create();
    $author->assignRole('author');
    $category = Category::factory()->create();
    $response = $this->actingAs($author, 'sanctum')
        ->postJson('/api/v1/articles', [
            'title' => 'Test Article',
            'slug' => 'test-article',
            'category_id' => $category->id,
            'body' => 'This is a test article.',
        ]);
    $response->assertCreated();
});
test('author cannot update another authors article', function () {
    Permission::findOrCreate('edit own articles', 'web');

    $authorRole = Role::findOrCreate('author', 'web');
    $authorRole->givePermissionTo('edit own articles');

    $author1 = User::factory()->create();
    $author1->assignRole('author');

    $author2 = User::factory()->create();
    $author2->assignRole('author');

    $category = Category::factory()->create();
    $article = $author2->articles()->create([
        'category_id' => $category->id,
        'title' => 'Original Article',
        'slug' => 'original-article',
        'body' => 'Original body',
    ]);

    $response = $this->actingAs($author1, 'sanctum')
        ->patchJson("/api/v1/articles/{$article->id}", [
            'title' => 'Updated Article',
        ]);
    $response->assertForbidden();

});
test('guest cannot access protected routes', function () {
    $response = $this->postJson('/api/v1/articles', [
        'title' => 'Test Article',
        'slug' => 'test-article',
        'category_id' => 1,
        'body' => 'This is a test article.',
    ]);
    $response->assertUnauthorized();
});
