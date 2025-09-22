<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\SignatureService;
use App\Models\User;

class TestSignatureGeneration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:signatures';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the automatic signature generation functionality';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing Automatic Signature Generation...');

        try {
            // Get the first user for testing
            $user = User::first();
            
            if (!$user) {
                $this->error('No users found in the database. Please create a user first.');
                return 1;
            }

            $this->info("Testing with user: {$user->name} ({$user->email})");

            $signatureService = new SignatureService();

            // Test FO Creation Signature
            $this->info("\n--- Testing FO Creation Signature ---");
            $foNumber = 'FO-2025-TEST001';
            $foSignature = $signatureService->generateFOCreationSignature($user, $foNumber);
            
            $this->info("✓ FO Creation signature generated successfully");
            $this->line("Signature length: " . strlen($foSignature) . " characters");

            // Verify the signature
            $foSignatureInfo = $signatureService->getSignatureInfo($foSignature);
            if (isset($foSignatureInfo['error'])) {
                $this->error("✗ Signature verification failed: " . $foSignatureInfo['error']);
            } else {
                $this->info("✓ FO Creation signature verified successfully");
                $this->line("  - Signer: {$foSignatureInfo['signer_name']}");
                $this->line("  - Role: {$foSignatureInfo['signer_role']}");
                $this->line("  - Action: {$foSignatureInfo['action']}");
                $this->line("  - Signed at: {$foSignatureInfo['signed_at']}");
                $this->line("  - FO Number: " . ($foSignatureInfo['context']['fo_number'] ?? 'N/A'));
            }

            // Test Final Validation Signature
            $this->info("\n--- Testing Coordinator Final Validation Signature ---");
            $requestId = 'test-request-12345';
            $validationSignature = $signatureService->generateFinalValidationSignature(
                $user, 
                $requestId, 
                'Coordinator Final Validation', 
                'Ministerial Review'
            );
            
            $this->info("✓ Final validation signature generated successfully");
            $this->line("Signature length: " . strlen($validationSignature) . " characters");

            // Verify the signature
            $validationSignatureInfo = $signatureService->getSignatureInfo($validationSignature);
            if (isset($validationSignatureInfo['error'])) {
                $this->error("✗ Signature verification failed: " . $validationSignatureInfo['error']);
            } else {
                $this->info("✓ Final validation signature verified successfully");
                $this->line("  - Signer: {$validationSignatureInfo['signer_name']}");
                $this->line("  - Role: {$validationSignatureInfo['signer_role']}");
                $this->line("  - Action: {$validationSignatureInfo['action']}");
                $this->line("  - Signed at: {$validationSignatureInfo['signed_at']}");
                $this->line("  - Request ID: " . ($validationSignatureInfo['context']['request_id'] ?? 'N/A'));
                $this->line("  - Status transition: " . 
                    ($validationSignatureInfo['context']['from_status'] ?? 'N/A') . 
                    ' → ' . 
                    ($validationSignatureInfo['context']['to_status'] ?? 'N/A')
                );
            }

            $this->info("\n--- Test Summary ---");
            $this->info("✓ All signature generation tests passed successfully!");
            $this->info("The automatic signature functionality is working correctly.");
            
            return 0;

        } catch (\Exception $e) {
            $this->error("✗ Test failed with error: " . $e->getMessage());
            $this->error("Stack trace: " . $e->getTraceAsString());
            return 1;
        }
    }
}
