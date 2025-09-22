<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Request;
use App\Models\SchedulingSheet;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TestFoCreation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-fo-creation';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test FO scheduling creation functionality';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing FO Creation functionality...');
        
        // Get available requests
        $requests = Request::where('current_status', 'FO Preparation')
                          ->whereDoesntHave('schedulingSheets')
                          ->get();
        
        $this->info("Found {$requests->count()} requests available for FO scheduling");
        
        if ($requests->isEmpty()) {
            $this->error('No requests available for FO scheduling');
            return;
        }
        
        // Display requests
        foreach ($requests as $request) {
            $this->info("- {$request->request_unique_number} (ID: {$request->id})");
        }
        
        // Test creation with first request
        $testRequest = $requests->first();
        $testCollection = collect([$testRequest]);
        
        $this->info("\nTesting FO creation with request: {$testRequest->request_unique_number}");
        
        try {
            // Set up authenticated user for testing
            $user = User::where('email', 'admin@example.com')->first();
            if (!$user) {
                $user = User::first();
            }
            
            if (!$user) {
                $this->error('No users found in database');
                return;
            }
            
            $this->info("Using user: {$user->name} (ID: {$user->id})");
            auth()->login($user);
            
            // Generate FO number
            $year = now()->year;
            $count = SchedulingSheet::whereYear('created_at', $year)->count() + 1;
            $foNumber = "FO-{$year}-" . str_pad($count, 6, '0', STR_PAD_LEFT);
            
            $this->info("Generated FO number: {$foNumber}");
            
            // Create scheduling sheet
            $schedulingSheet = SchedulingSheet::create([
                'fo_number' => $foNumber,
                'prepared_by_user_id' => auth()->id(),
                'submission_date' => now(),
                'processing_status' => 'Sent to Secretariat',
            ]);
            
            $this->info("Created scheduling sheet with ID: {$schedulingSheet->id}");
            
            // Attach requests
            $schedulingSheet->requests()->attach($testCollection->pluck('id')->toArray());
            $this->info("Attached requests to scheduling sheet");
            
            // Update request status
            Request::whereIn('id', $testCollection->pluck('id'))->update([
                'current_status' => 'Transmission to Secretariat'
            ]);
            $this->info("Updated request status");
            
            // Calculate totals
            $schedulingSheet->calculateTotals();
            $this->info("Calculated totals");
            
            $this->info("\n✅ FO Creation test completed successfully!");
            $this->info("FO Number: {$foNumber}");
            $this->info("Total Amount: {$schedulingSheet->total_amount}");
            
        } catch (\Exception $e) {
            $this->error("❌ FO Creation test failed: {$e->getMessage()}");
            $this->error("Stack trace: {$e->getTraceAsString()}");
        }
    }
}
