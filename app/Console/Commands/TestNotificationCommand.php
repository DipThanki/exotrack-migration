<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Notification;

class TestNotificationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:notification {user_id?} {--count=1}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send test notifications using custom notification table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->argument('user_id') ?? User::first()?->id;
        $count = $this->option('count');
        
        if (!$userId) {
            $this->error('No users found in the database.');
            return 1;
        }
        
        $user = User::find($userId);
        
        if (!$user) {
            $this->error('User not found.');
            return 1;
        }
        
        $adminUser = User::where('type', 'admin')->first() ?? $user;
        
        $this->info("Sending {$count} test notification(s) to: {$user->email}");
        
        for ($i = 1; $i <= $count; $i++) {
            // Create notification using current table structure
            Notification::create([
                'user_id' => $user->id,
                'from_user_id' => $adminUser->id,
                'push_type' => 0,
                'title' => "API Test Notification #{$i}",
                'message' => "This is test notification #{$i} for testing the notification list API. Your custom notification table is working properly!",
                'read' => false,
                'object_id' => null,
                'object_type' => 'api_test',
                'extra' => json_encode([
                    'type' => 'api_test',
                    'notification_number' => $i,
                    'sent_via' => 'command'
                ])
            ]);
        }
        
        $this->info('Test notifications created successfully!');
        $this->info('You can now test the API endpoint: POST /api/V1/notifications');
        
        return 0;
    }
}
