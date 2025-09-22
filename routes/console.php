<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule OTP cleanup to run hourly
Schedule::command('otp:cleanup --force')
    ->hourly()
    ->description('Clean up expired password reset OTPs');
