<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update existing request statuses to new simplified stage names
        DB::table('requests')
            ->where('current_status', 'Secretariat Verification')
            ->update(['current_status' => 'Secretariat Review']);

        DB::table('requests')
            ->where('current_status', 'Secretariat Decision')
            ->update(['current_status' => 'Secretariat Review']);

        DB::table('requests')
            ->where('current_status', 'File Approved')
            ->update(['current_status' => 'Coordinator Review']);

        DB::table('requests')
            ->where('current_status', 'Coordinator Decision')
            ->update(['current_status' => 'Coordinator Review']);

        DB::table('requests')
            ->where('current_status', 'Select Financial Authorities')
            ->update(['current_status' => 'Financial Review']);

        DB::table('requests')
            ->where('current_status', 'Authority Selection')
            ->update(['current_status' => 'Financial Review']);

        DB::table('requests')
            ->whereIn('current_status', ['DGI Tax Review', 'DGDA Customs Review', 'DGEAD Admin Revenue Review', 'Authority Validation', 'All Authorities Approved'])
            ->update(['current_status' => 'Financial Review']);

        DB::table('requests')
            ->whereIn('current_status', ['DTMF Team Process', 'Generate FO Document'])
            ->update(['current_status' => 'FO Preparation']);

        DB::table('requests')
            ->where('current_status', 'Secretariat Note')
            ->update(['current_status' => 'Transmission to Secretariat']);

        DB::table('requests')
            ->whereIn('current_status', ['Coordinator Final Review', 'Forward to Minister'])
            ->update(['current_status' => 'Coordinator Final Validation']);

        DB::table('requests')
            ->whereIn('current_status', ['Minister Decision', 'Send to DTMF Director'])
            ->update(['current_status' => 'Ministerial Review']);

        DB::table('requests')
            ->whereIn('current_status', [
                'DTMF Director Process', 
                'Director Certificate Issue', 
                'Director Document Check', 
                'Secretariat Print Documents'
            ])
            ->update(['current_status' => 'Title Generation']);

        DB::table('requests')
            ->where('current_status', 'Applicant Collection')
            ->update(['current_status' => 'Completed']);

        // Update request tracks if needed
        DB::table('request_tracks')
            ->where('status', 'Secretariat Verification')
            ->update(['status' => 'Secretariat Review']);

        DB::table('request_tracks')
            ->where('status', 'Coordinator Decision')
            ->update(['status' => 'Coordinator Review']);

        DB::table('request_tracks')
            ->whereIn('status', ['DGI Tax Review', 'DGDA Customs Review', 'DGEAD Admin Revenue Review'])
            ->update(['status' => 'Financial Review']);

        DB::table('request_tracks')
            ->where('status', 'DTMF Team Process')
            ->update(['status' => 'FO Preparation']);

        DB::table('request_tracks')
            ->where('status', 'Secretariat Note')
            ->update(['status' => 'Transmission to Secretariat']);

        DB::table('request_tracks')
            ->where('status', 'Coordinator Final Review')
            ->update(['status' => 'Coordinator Final Validation']);

        DB::table('request_tracks')
            ->where('status', 'DTMF Director Process')
            ->update(['status' => 'Title Generation']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse the changes if needed
        DB::table('requests')
            ->where('current_status', 'Secretariat Review')
            ->update(['current_status' => 'Secretariat Verification']);

        DB::table('requests')
            ->where('current_status', 'Coordinator Review')
            ->update(['current_status' => 'Coordinator Decision']);

        DB::table('requests')
            ->where('current_status', 'Financial Review')
            ->update(['current_status' => 'Authority Selection']);

        DB::table('requests')
            ->where('current_status', 'FO Preparation')
            ->update(['current_status' => 'DTMF Team Process']);

        DB::table('requests')
            ->where('current_status', 'Transmission to Secretariat')
            ->update(['current_status' => 'Secretariat Note']);

        DB::table('requests')
            ->where('current_status', 'Coordinator Final Validation')
            ->update(['current_status' => 'Coordinator Final Review']);

        DB::table('requests')
            ->where('current_status', 'Title Generation')
            ->update(['current_status' => 'DTMF Director Process']);
    }
};
