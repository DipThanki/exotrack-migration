<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use App\Mail\StageChangeNotification;
use App\Models\Request;

class TestStageChangeEmail extends Command
{
    protected $signature = 'test:email {request_id} {email}';
    protected $description = 'Test stage change email notification';

    public function handle()
    {
        $requestId = $this->argument('request_id');
        $email = $this->argument('email');

        try {
            $request = Request::with(['user', 'tracks', 'project'])->findOrFail($requestId);
            
            Mail::to($email)->send(new StageChangeNotification(
                $request,
                'Secretariat Review',
                'Coordinator Review',
                'This is a test email notification for stage change.'
            ));

            $this->info("Email sent successfully to {$email}");
        } catch (\Exception $e) {
            $this->error("Failed to send email: " . $e->getMessage());
        }
    }
}
