<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TestUserSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Create a test admin user if none exists
        if (User::count() === 0) {
            User::create([
                'name' => 'Admin User',
                'first_name' => 'Admin',
                'last_name' => 'User',
                'email' => 'admin@example.com',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'type' => 'admin',
                'status' => 1,
            ]);
            
            $this->command->info('Test admin user created: admin@example.com / password');
        } else {
            $this->command->info('Users already exist, skipping seeder.');
        }
    }
}
