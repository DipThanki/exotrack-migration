<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateTestUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-test {email=test@example.com}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a test user for OTP testing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $email = $this->argument('email');
        
        // Check if user already exists
        $existingUser = User::where('email', $email)->first();
        if ($existingUser) {
            $this->info("User already exists with email: {$email}");
            return Command::SUCCESS;
        }
        
        // Create test user
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'User', 
            'name' => 'Test User',
            'email' => $email,
            'password' => Hash::make('password'),
            'type' => 'user',
            'status' => 'active'
        ]);
        
        $this->info("Test user created successfully!");
        $this->line("Email: {$user->email}");
        $this->line("Password: password");
        
        return Command::SUCCESS;
    }
}
