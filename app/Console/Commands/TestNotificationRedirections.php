<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Notification;
use App\Models\User;
use App\Models\Request;
use App\Models\Project;
use App\Models\Contract;
use App\Models\SchedulingSheet;

class TestNotificationRedirections extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:notification-redirections {user_email?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test notification redirections with real data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userEmail = $this->argument('user_email') ?? 'developer@example.com';
        
        $user = User::where('email', $userEmail)->first();
        
        if (!$user) {
            $this->error("User with email {$userEmail} not found!");
            return 1;
        }
        
        $this->info("Testing notification redirections for user: {$user->name} ({$user->email})");
        $this->info("User ID: {$user->id}");
        $this->line('');
        
        // Clean up old test notifications
        $this->info('Cleaning up old test notifications...');
        Notification::where('user_id', $user->id)
            ->where('title', 'like', '%Test Notification%')
            ->delete();
        
        // Get real IDs from database
        $request = Request::first();
        $project = Project::first();
        $contract = Contract::first();
        $foScheduling = SchedulingSheet::first();
        
        $this->info('Creating notifications with real database IDs:');
        $this->line('');
        
        // Create Request notification
        if ($request) {
            $this->createNotification(
                $user,
                'request',
                $request->id,
                'New Request Notification',
                "Request #{$request->request_unique_number} needs your attention"
            );
            $this->info("✓ Request notification created with ID: {$request->id}");
        } else {
            $this->warn("✗ No requests found in database");
        }
        
        // Create Project notification
        if ($project) {
            $this->createNotification(
                $user,
                'project',
                $project->id,
                'Project Update',
                "Project '{$project->name}' has been updated"
            );
            $this->info("✓ Project notification created with ID: {$project->id}");
        } else {
            $this->warn("✗ No projects found in database");
        }
        
        // Create Contract notification
        if ($contract) {
            $this->createNotification(
                $user,
                'contract',
                $contract->id,
                'Contract Notification',
                "Contract #{$contract->id} requires review"
            );
            $this->info("✓ Contract notification created with ID: {$contract->id}");
        } else {
            $this->warn("✗ No contracts found in database");
        }
        
        // Create FO Scheduling notification
        if ($foScheduling) {
            $this->createNotification(
                $user,
                'fo_scheduling',
                $foScheduling->id,
                'FO Scheduling Alert',
                "FO Scheduling #{$foScheduling->fo_number} has been assigned to you"
            );
            $this->info("✓ FO Scheduling notification created with ID: {$foScheduling->id}");
        } else {
            $this->warn("✗ No FO schedulings found in database");
        }
        
        // Create Security notification (no ID needed)
        $this->createNotification(
            $user,
            'security',
            null,
            'Security Alert',
            'Your password should be changed for security reasons'
        );
        $this->info("✓ Security notification created");
        
        // Show summary
        $this->line('');
        $this->info('Summary:');
        $totalNotifications = Notification::where('user_id', $user->id)->count();
        $unreadNotifications = Notification::where('user_id', $user->id)->where('read', false)->count();
        
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Notifications', $totalNotifications],
                ['Unread Notifications', $unreadNotifications],
                ['User Email', $user->email],
                ['User ID', $user->id],
            ]
        );
        
        $this->line('');
        $this->info('✅ Notification redirections test completed!');
        $this->info('');
        $this->info('Next steps:');
        $this->info('1. Login to Filament admin as: ' . $user->email);
        $this->info('2. Click on the notification bell icon');
        $this->info('3. Click on each notification to test redirection');
        $this->info('');
        $this->info('Expected redirections:');
        $this->info('- Request notification → Request details page');
        $this->info('- Project notification → Project view/edit page');
        $this->info('- Contract notification → Contract view/edit page');
        $this->info('- FO Scheduling notification → FO Scheduling view/edit page');
        $this->info('- Security notification → Change password page');
        
        return 0;
    }
    
    private function createNotification($user, $objectType, $objectId, $title, $message)
    {
        Notification::create([
            // Laravel notification fields
            'type' => 'App\\Notifications\\FilamentDatabaseNotification',
            'notifiable_type' => 'App\\Models\\User',
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'title' => $title,
                'message' => $message,
                'object_type' => $objectType,
                'object_id' => $objectId,
            ]),
            'read_at' => null,
            
            // Custom notification fields (kept for compatibility)
            'user_id' => $user->id,
            'from_user_id' => $user->id, // Self-notification for testing
            'title' => $title,
            'message' => $message,
            'object_type' => $objectType,
            'object_id' => $objectId,
            'push_type' => 1,
            'read' => false,
        ]);
    }
}
