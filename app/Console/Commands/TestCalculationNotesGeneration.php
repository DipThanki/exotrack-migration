<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Request;
use App\Services\CalculationNotesService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class TestCalculationNotesGeneration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:calculation-notes {request_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test calculation notes PDF generation and storage';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Calculation Notes Generation...');
        
        // Get request ID from argument or find a suitable request
        $requestId = $this->argument('request_id');
        
        if (!$requestId) {
            // Find a request with approved entities
            $request = Request::whereHas('entities', function($query) {
                $query->where('status', 'approved');
            })->with(['user', 'project', 'contract', 'entities'])->first();
            
            if (!$request) {
                $this->error('No suitable request found with approved entities.');
                $this->info('Creating a test request...');
                return $this->createTestRequest();
            }
        } else {
            $request = Request::with(['user', 'project', 'contract', 'entities'])->find($requestId);
            
            if (!$request) {
                $this->error("Request with ID {$requestId} not found.");
                return 1;
            }
        }
        
        $this->info("Testing with Request ID: {$request->id}");
        $this->info("Request Number: {$request->request_unique_number}");
        $this->info("Applicant: " . ($request->user->name ?? 'N/A'));
        $this->info("Project: " . ($request->project->name ?? 'N/A'));
        
        // Check if request has approved entities
        $approvedEntities = $request->entities->where('status', 'approved');
        $this->info("Approved Entities: {$approvedEntities->count()}");
        
        if ($approvedEntities->isEmpty()) {
            $this->warn('No approved entities found. Adding test entities...');
            $this->createTestEntities($request);
        }
        
        try {
            // Test the calculation notes service
            $calculationService = new CalculationNotesService();
            
            $this->info('Generating calculation notes PDF...');
            $filename = $calculationService->generateCalculationNotes($request);
            
            $this->info("PDF generated successfully: {$filename}");
            
            // Check if file exists
            $publicExists = Storage::disk('public')->exists('calculation-notes/' . $filename);
            $s3Exists = false;
            
            $this->info("File exists on public disk: " . ($publicExists ? 'YES' : 'NO'));
            
            // Check S3 storage if configured
            if (config('filesystems.disks.s3.key')) {
                try {
                    $s3Exists = Storage::disk('s3')->exists('calculation-notes/' . $filename);
                    $this->info("File exists on S3: " . ($s3Exists ? 'YES' : 'NO'));
                    
                    if (!$s3Exists) {
                        $this->warn('Attempting to upload to S3...');
                        $pdfContent = Storage::disk('public')->get('calculation-notes/' . $filename);
                        Storage::disk('s3')->put('calculation-notes/' . $filename, $pdfContent);
                        $this->info('File uploaded to S3 successfully!');
                    }
                } catch (\Exception $e) {
                    $this->error('S3 Error: ' . $e->getMessage());
                }
            } else {
                $this->warn('S3 not configured. Check AWS credentials in .env file.');
                $this->info('Required S3 env variables:');
                $this->info('- AWS_ACCESS_KEY_ID');
                $this->info('- AWS_SECRET_ACCESS_KEY');
                $this->info('- AWS_DEFAULT_REGION');
                $this->info('- AWS_BUCKET');
            }
            
            // Test document record creation
            $this->info('Creating document record...');
            $document = $calculationService->createDocumentRecord($request, $filename);
            $this->info("Document record created with ID: {$document->id}");
            
            // Display file information
            if ($publicExists) {
                $filePath = storage_path('app/public/calculation-notes/' . $filename);
                $fileSize = file_exists($filePath) ? filesize($filePath) : 0;
                $this->info("File size: " . number_format($fileSize) . ' bytes');
                $this->info("File path: {$filePath}");
            }
            
            $this->info('\n✅ Test completed successfully!');
            return 0;
            
        } catch (\Exception $e) {
            $this->error('❌ Test failed: ' . $e->getMessage());
            Log::error('Calculation notes generation test failed', [
                'request_id' => $request->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }
    
    private function createTestRequest()
    {
        $this->warn('Test request creation not implemented in this demo.');
        $this->info('Please provide a valid request ID or ensure there are requests with approved entities in the database.');
        return 1;
    }
    
    private function createTestEntities($request)
    {
        $this->warn('Test entity creation not implemented in this demo.');
        $this->info('Please ensure the request has approved entities before testing.');
    }
}
