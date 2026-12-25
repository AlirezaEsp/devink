<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Admin permissions
            'manage users',
            'manage roles',
            'manage categories',
            'manage articles',
            'manage comments',
            'manage reports',

            // Author permissions
            'create articles',
            'view own articles',
            'edit own articles',
            'delete own articles',
            'publish own articles',
            'unpublish own articles',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }
}
