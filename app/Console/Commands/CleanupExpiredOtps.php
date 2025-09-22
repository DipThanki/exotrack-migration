<?php

namespace App\Console\Commands;

use App\Models\PasswordResetOtp;
use Illuminate\Console\Command;
use Carbon\Carbon;

class CleanupExpiredOtps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'otp:cleanup {--force : Force cleanup without confirmation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired password reset OTPs from the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $expiredCount = PasswordResetOtp::where('expires_at', '<', now())
            ->orWhere('is_used', true)
            ->count();

        if ($expiredCount === 0) {
            $this->info('No expired OTPs found to cleanup.');
            return Command::SUCCESS;
        }

        if (!$this->option('force')) {
            if (!$this->confirm("Found {$expiredCount} expired/used OTPs. Do you want to delete them?")) {
                $this->info('Cleanup cancelled.');
                return Command::SUCCESS;
            }
        }

        $deletedCount = PasswordResetOtp::where('expires_at', '<', now())
            ->orWhere('is_used', true)
            ->delete();

        $this->info("Successfully deleted {$deletedCount} expired/used OTPs.");
        
        return Command::SUCCESS;
    }
}
