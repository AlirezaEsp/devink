<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::findOrCreate('admin', 'web');
        $authorRole = Role::findOrCreate('author', 'web');
        $userRole = Role::findOrCreate('user', 'web');

        // Admin permissions
        $adminRole->syncPermissions([
            'manage users',
            'manage roles',
            'manage categories',
            'manage articles',
            'manage comments',
            'manage reports',
            'create articles',
            'view own articles',
            'edit own articles',
            'delete own articles',
            'publish own articles',
            'unpublish own articles',
        ]);

        // Author permissions
        $authorRole->syncPermissions([
            'create articles',
            'view own articles',
            'edit own articles',
            'delete own articles',
            'publish own articles',
            'unpublish own articles',
        ]);

        // User permissions
        $userRole->syncPermissions([]);
    }
}
