<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Request;
use App\Services\EmailNotificationService;

class TestEmailNotifications extends Command
{
    protected $signature = 'test:email-notifications {request_id}';
    protected $description = 'Test the new email notification system';

    public function handle()
    {
        $requestId = $this->argument('request_id');
        
        try {
            $request = Request::with(['user', 'project', 'schedulingSheets'])->findOrFail($requestId);
            
            $this->info("Testing email notifications for request: {$request->request_unique_number}");
            
            // Test application submitted notification
            $this->info("Testing: Application Submitted notification");
            EmailNotificationService::onApplicationSubmitted($request);
            
            // Test secretariat review approved
            $this->info("Testing: Secretariat Review Approved notification");
            EmailNotificationService::onSecretariatReview($request, 'approve', 'Test comment from secretariat');
            
            // Test coordinator review approved
            $this->info("Testing: Coordinator Review Approved notification");
            EmailNotificationService::onCoordinatorReview($request, 'validate', 'Test comment from coordinator');
            
            // Test all tax authorities finish
            $this->info("Testing: All Tax Authorities Finish notification");
            EmailNotificationService::onAllTaxAuthoritiesFinish($request);
            
            // Test FO created
            $this->info("Testing: FO Created notification");
            $schedulingSheet = $request->schedulingSheets()->first();
            EmailNotificationService::onFoCreated($request, $schedulingSheet);
            
            // Test final documents ready
            $this->info("Testing: Final Documents Ready notification");
            EmailNotificationService::onFinalDocumentsReady($request);
            
            $this->info("All email notifications have been queued successfully!");
            $this->warn("Check your mail logs/queue to verify emails are being sent.");
            
        } catch (\Exception $e) {
            $this->error("Failed to test email notifications: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
        }
    }
}
