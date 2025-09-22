<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Get the first user
$user = App\Models\User::first();

if ($user) {
    // Create a test notification
    App\Models\Notification::create([
        'user_id' => $user->id,
        'title' => 'Test Notification from Script',
        'message' => 'This is a test notification created at ' . now()->format('Y-m-d H:i:s'),
        'object_type' => 'test',
        'object_id' => 1,
        'read' => false
    ]);
    
    echo "✅ Test notification created successfully for user ID: {$user->id} ({$user->name})" . PHP_EOL;
    
    // Check total notifications for this user
    $total = App\Models\Notification::where('user_id', $user->id)->count();
    $unread = App\Models\Notification::where('user_id', $user->id)->where('read', false)->count();
    
    echo "📊 User now has {$total} total notifications ({$unread} unread)" . PHP_EOL;
} else {
    echo "❌ No users found in the database" . PHP_EOL;
}
