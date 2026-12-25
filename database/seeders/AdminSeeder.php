<?php

namespace Database\Seeders;

use App\Features\Account\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('admin.email');

        if (! $email) {
            throw new RuntimeException('Admin email is not configured.');
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            throw new RuntimeException("Admin user with email {$email} does not exist.");
        }
        $user->assignRole('admin');

    }
}
