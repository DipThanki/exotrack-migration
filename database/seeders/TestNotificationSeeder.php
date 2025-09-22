<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Notification;
use Carbon\Carbon;

class TestNotificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Find existing super admin users (admin@example.com or developer@example.com)
        $superAdmin = User::whereIn('email', ['admin@example.com', 'developer@example.com'])
            ->where('role', 'Super Admin')
            ->first();
        
        if (!$superAdmin) {
            $this->command->error('No Super Admin user found. Please run UsersSeeder first.');
            return;
        }
        
        $this->command->info("Found Super Admin user: {$superAdmin->email} (ID: {$superAdmin->id})");
        
        // Get an admin user as sender
        $adminUser = User::where('type', 'admin')->first() ?? $superAdmin;
        
        $this->command->info("Creating test notifications for Super Admin: {$superAdmin->email}");
        
        // Create various types of test notifications
        $notifications = [
            [
                'title' => 'Welcome to ExoTrack',
                'message' => 'Welcome to the ExoTrack notification system! This is your first test notification.',
                'object_type' => 'system',
                'extra' => ['type' => 'welcome', 'priority' => 'high']
            ],
            [
                'title' => 'New Project Created',
                'message' => 'A new project "Sample Construction Project" has been created and requires your attention.',
                'object_type' => 'project',
                'extra' => ['type' => 'project_created', 'project_name' => 'Sample Construction Project']
            ],
            [
                'title' => 'Request Status Update',
                'message' => 'Request #REQ-001 status has been updated to "Under Review". Please check the details.',
                'object_type' => 'request',
                'extra' => ['type' => 'status_update', 'request_number' => 'REQ-001', 'status' => 'under_review']
            ],
            [
                'title' => 'Contract Pending Signature',
                'message' => 'Contract #CON-2025-001 is pending your signature. Please review and sign at your earliest convenience.',
                'object_type' => 'contract',
                'extra' => ['type' => 'signature_required', 'contract_ref' => 'CON-2025-001']
            ],
            [
                'title' => 'System Maintenance Notice',
                'message' => 'Scheduled maintenance will occur on Sunday at 2:00 AM. The system will be unavailable for approximately 30 minutes.',
                'object_type' => 'system',
                'extra' => ['type' => 'maintenance', 'scheduled_time' => '2025-08-04 02:00:00']
            ],
            [
                'title' => 'Document Upload Completed',
                'message' => 'Your document "Project Blueprint v2.pdf" has been successfully uploaded and is now available for review.',
                'object_type' => 'document',
                'extra' => ['type' => 'upload_complete', 'filename' => 'Project Blueprint v2.pdf']
            ],
            [
                'title' => 'Team Member Added',
                'message' => 'John Doe has been added to your project team as a Project Manager. Welcome the new team member!',
                'object_type' => 'team',
                'extra' => ['type' => 'member_added', 'member_name' => 'John Doe', 'role' => 'Project Manager']
            ],
            [
                'title' => 'Payment Reminder',
                'message' => 'Invoice #INV-2025-001 is due in 3 days. Please ensure timely payment to avoid any delays.',
                'object_type' => 'financial',
                'extra' => ['type' => 'payment_reminder', 'invoice_number' => 'INV-2025-001', 'due_days' => 3]
            ]
        ];
        
        foreach ($notifications as $index => $notificationData) {
            $notification = Notification::create([
                'user_id' => $superAdmin->id,
                'from_user_id' => $adminUser->id,
                'push_type' => 0,
                'title' => $notificationData['title'],
                'message' => $notificationData['message'],
                'read' => $index < 2 ? true : false, // Mark first 2 as read for testing
                'object_id' => null,
                'object_type' => $notificationData['object_type'],
                'extra' => json_encode($notificationData['extra']),
                'created_at' => Carbon::now()->subMinutes($index * 5), // Stagger creation times
                'updated_at' => Carbon::now()->subMinutes($index * 5)
            ]);
            
            $this->command->info("Created notification: {$notification->title}");
        }
        
        // Add one unread urgent notification
        $urgentNotification = Notification::create([
            'user_id' => $superAdmin->id,
            'from_user_id' => $adminUser->id,
            'push_type' => 1, // High priority
            'title' => '🚨 URGENT: Security Alert',
            'message' => 'Unusual login activity detected from IP 192.168.1.100. Please review your account security settings immediately.',
            'read' => false,
            'object_id' => null,
            'object_type' => 'security',
            'extra' => json_encode([
                'type' => 'security_alert',
                'priority' => 'urgent',
                'ip_address' => '192.168.1.100',
                'timestamp' => Carbon::now()->toISOString()
            ]),
            'created_at' => Carbon::now()->subMinutes(1),
            'updated_at' => Carbon::now()->subMinutes(1)
        ]);
        
        $this->command->info("Created urgent notification: {$urgentNotification->title}");
        
        $totalNotifications = Notification::where('user_id', $superAdmin->id)->count();
        $unreadCount = Notification::where('user_id', $superAdmin->id)->where('read', false)->count();
        
        $this->command->info("✅ Test notifications seeder completed!");
        $this->command->info("📊 Summary:");
        $this->command->info("   - User: {$superAdmin->email} (ID: {$superAdmin->id})");
        $this->command->info("   - Total notifications: {$totalNotifications}");
        $this->command->info("   - Unread notifications: {$unreadCount}");
        $this->command->info("   - Read notifications: " . ($totalNotifications - $unreadCount));
        $this->command->info("");
        $this->command->info("🧪 Test the API with:");
        $this->command->info("   POST /api/V1/notifications");
        $this->command->info("   (with authentication for user ID: {$superAdmin->id})");
    }
}
