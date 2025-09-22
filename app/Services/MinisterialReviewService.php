<?php

namespace App\Services;

use App\Models\SchedulingSheet;
use App\Models\RequestMinisterialApprowal;
use App\Models\RequestMinisterialApproval;
use App\Services\CertificateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MinisterialReviewService
{
    // Initialize ministerial review
    public function initializeReview(SchedulingSheet $sheet)
    {
        // Create approval records for each request in the FO
        foreach ($sheet->requests as $request) {
            foreach (['fiscal_advisor', 'chief_of_staff', 'minister_of_finance'] as $reviewerType) {
                RequestMinisterialApproval::create([
                    'request_id' => $request->id,
                    'scheduling_sheet_id' => $sheet->id,
                    'reviewer_type' => $reviewerType,
                ]);
            }
        }

        // Set sub-status to the first step
        $sheet->update(['ministerial_sub_status' => 'Fiscal Advisor Review']);
    }

    // Handle approval or rejection
    public function handleReview(RequestMinisterialApproval $approval, $status, $comment = null)
    {
        DB::transaction(function () use ($approval, $status, $comment) {

            // Update approval status and comment
            $approval->update([
                'status' => $status,
                'reviewer_user_id' => auth()->id(),
                'rejection_comment' => $comment,
                'reviewed_at' => now(),
            ]);

            $sheet = $approval->schedulingSheet;

            if ($status === 'rejected') {
                // If rejected, set the sub-status to the current reviewer
                $sheet->update(['ministerial_sub_status' => $approval->reviewerTypeDisplay]);
                
                // Update the specific request's status to "Rejected"
                $this->updateRequestStatusToRejected($approval->request, $approval, $sheet, $comment);
            } else {
                // If all approvals for the current stage are approved, move to the next stage
                $nextStage = $this->determineNextStage($sheet);
                $sheet->update(['ministerial_sub_status' => $nextStage]);

                // If minister_of_finance is approved, change the processing status to Title Generation
                if ($nextStage === null) {
                    $sheet->update(['processing_status' => 'Title Generation']);
                    
                    // SYNCHRONIZATION FIX: Update all associated request statuses to "Title Generation"
                    $this->updateRequestStatusesToTitleGeneration($sheet);
                }
            }
        });
    }

    // Determine the next stage of the review process
    public function determineNextStage(SchedulingSheet $sheet)
    {
        foreach (['fiscal_advisor', 'chief_of_staff', 'minister_of_finance'] as $reviewerType) {
            // Get all approvals for current reviewer type and check if any are pending
            // Only consider requests that haven't been rejected in previous stages
            $pendingApprovals = RequestMinisterialApproval::where('scheduling_sheet_id', $sheet->id)
                ->where('reviewer_type', $reviewerType)
                ->where('status', 'pending')
                ->whereHas('request', function($query) use ($sheet, $reviewerType) {
                    // Check if this request was rejected in any previous stage
                    $query->whereDoesntHave('ministerialApprovals', function($subQuery) use ($sheet, $reviewerType) {
                        $subQuery->where('scheduling_sheet_id', $sheet->id)
                            ->where('status', 'rejected');
                        
                        // Only check previous stages, not current or future ones
                        if ($reviewerType === 'chief_of_staff') {
                            $subQuery->where('reviewer_type', 'fiscal_advisor');
                        } elseif ($reviewerType === 'minister_of_finance') {
                            $subQuery->whereIn('reviewer_type', ['fiscal_advisor', 'chief_of_staff']);
                        }
                    });
                })
                ->count();

            if ($pendingApprovals > 0) {
                return match($reviewerType) {
                    'fiscal_advisor' => 'Fiscal Advisor Review',
                    'chief_of_staff' => 'Chief of Staff Review',
                    'minister_of_finance' => 'Minister of Finance Review',
                    default => null
                };
            }
        }

        return null; // All stages complete
    }

    /**
     * Update a specific request's status to "Rejected" when rejected during ministerial review
     */
    private function updateRequestStatusToRejected($request, RequestMinisterialApproval $approval, SchedulingSheet $sheet, $comment = null)
    {
        // Update request status to "Rejected"
        $request->update([
            'current_status' => 'Rejected',
            'sub_status' => 'rejected'
        ]);

        // Create request track record for audit trail
        \App\Models\RequestTrack::create([
            'request_id' => $request->id,
            'user_id' => auth()->id(),
            'role' => auth()->user()->getRoleNames()->first() ?? 'System',
            'status' => 'Rejected',
            'sub_status' => 'rejected',
            'remarks' => 'Rejected during ' . $approval->reviewerTypeDisplay,
            'comment' => 'FO ' . $sheet->fo_number . ' - Request rejected at ' . $approval->reviewerTypeDisplay . ($comment ? ': ' . $comment : ''),
            'action_at' => now(),
        ]);

        \Log::info('Updated request status to Rejected during ministerial review', [
            'request_id' => $request->id,
            'fo_number' => $sheet->fo_number,
            'reviewer_type' => $approval->reviewer_type,
            'reviewer_type_display' => $approval->reviewerTypeDisplay,
            'sheet_id' => $sheet->id,
            'comment' => $comment
        ]);

        // Send email notification to relevant parties about the rejection
        \App\Services\EmailNotificationService::onMinisterialRejection($request, $approval, $sheet, $comment);
    }

    /**
     * Update all approved requests in the FO to "Title Generation" status
     * This ensures synchronization between FO status and request statuses
     */
    private function updateRequestStatusesToTitleGeneration(SchedulingSheet $sheet)
    {
        // Get all requests that were approved through all ministerial stages
        $approvedRequests = $sheet->requests()->whereHas('ministerialApprovals', function($query) use ($sheet) {
            $query->where('scheduling_sheet_id', $sheet->id)
                  ->where('reviewer_type', 'minister_of_finance')
                  ->where('status', 'approved');
        })->get();

        // Update each approved request's status to "Title Generation"
        foreach ($approvedRequests as $request) {
            // Only update if the request hasn't been rejected in any stage
            $hasRejections = $request->ministerialApprovals()
                ->where('scheduling_sheet_id', $sheet->id)
                ->where('status', 'rejected')
                ->exists();

            if (!$hasRejections) {
                $request->update([
                    'current_status' => 'Title Generation',
                    'sub_status' => 'in_progress'
                ]);

                // Create request track record for audit trail
                \App\Models\RequestTrack::create([
                    'request_id' => $request->id,
                    'user_id' => auth()->id(),
                    'role' => auth()->user()->getRoleNames()->first() ?? 'System',
                    'status' => 'Title Generation',
                    'sub_status' => 'status_change',
                    'remarks' => 'Automatically moved to Title Generation after completing Ministerial Review',
                    'comment' => 'FO ' . $sheet->fo_number . ' - All ministerial approvals completed successfully',
                    'action_at' => now(),
                ]);

                // Notify applicant (db + email) and stakeholders for Title Generation
                try {
                    // Applicant db notification
                    if ($request->user) {
                        \App\Models\Notification::create([
                            'user_id' => $request->user->id,
                            'from_user_id' => auth()->id(),
                            'push_type' => 1,
                            'title' => 'Statut de la demande mis à jour',
                            'message' => "Votre demande a été déplacée vers 'Title Generation'.",
                            'read' => false,
                            'object_id' => $request->id,
                            'object_type' => 'request',
                            'extra' => json_encode([
                                'previous_status' => 'Ministerial Review',
                                'new_status' => 'Title Generation',
                                'request_title' => $request->title ?? ('Request #' . $request->id),
                            ])
                        ]);
                        \App\Services\EmailNotificationService::broadcast([$request->user], $request, "Mise à jour de l'étape : Title Generation", "Votre dossier est maintenant à l'étape 'Title Generation'.");
                    }
                    // Stakeholders (DTMF Director + Secretariat + Admin roles)
                    $recipients = collect();
                    foreach (['DTMF Director','Secretariat','Admin','Super Admin'] as $roleName) {
                        try { $recipients = $recipients->merge(\App\Models\User::role($roleName)->get()); } catch (\Exception $e) {}
                    }
                    $recipients = $recipients->unique('id');
                    if ($recipients->isNotEmpty()) {
                        $subject = "Mise à jour de l'étape : Title Generation";
                        $body = "Le dossier {$request->request_unique_number} est maintenant à l'étape 'Title Generation'.";
                        \App\Services\NotificationService::sendRequestNotification('stage_change', $subject, $body, $request, auth()->user(), $recipients->all());
                        \App\Services\EmailNotificationService::broadcast($recipients, $request, $subject, $body);
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to notify Title Generation stakeholders', ['error' => $e->getMessage(), 'request_id' => $request->id]);
                }
                
                // Generate Tax Exemption Certificate when moving to Title Generation
                $this->generateTaxExemptionCertificate($request, $sheet);
            }
        }

        \Log::info('Updated request statuses to Title Generation', [
            'fo_number' => $sheet->fo_number,
            'approved_requests_count' => $approvedRequests->count(),
            'sheet_id' => $sheet->id
        ]);
    }
    
    /**
     * Generate Tax Exemption Certificate for a request
     */
    private function generateTaxExemptionCertificate($request, $sheet): void
    {
        try {
            \Log::info('Starting certificate generation via Ministerial Review Service', [
                'request_id' => $request->id,
                'fo_number' => $sheet->fo_number,
                'request_status' => $request->current_status,
                'user_id' => auth()->id()
            ]);
            
            $certificateService = new CertificateService();
            
            // Ensure request has necessary relationships loaded
            $request->load(['project', 'user', 'entities']);
            
            // Debug: Check if relationships are loaded
            \Log::info('Relationships loaded for certificate generation', [
                'request_id' => $request->id,
                'has_project' => $request->project ? true : false,
                'has_user' => $request->user ? true : false,
                'entities_count' => $request->entities ? $request->entities->count() : 0,
                'project_name' => $request->project->name ?? 'N/A',
                'user_name' => $request->user->name ?? 'N/A'
            ]);
            
            $filename = $certificateService->generateCertificate($request);
            
            // Verify file was created
            $filePath = storage_path('app/public/Downloads/' . $filename);
            $fileExists = file_exists($filePath);
            
            \Log::info('Tax Exemption Certificate generated successfully via Ministerial Review Service', [
                'request_id' => $request->id,
                'fo_number' => $sheet->fo_number,
                'filename' => $filename,
                'file_path' => $filePath,
                'file_exists' => $fileExists,
                'file_size' => $fileExists ? filesize($filePath) : 0,
                'user_id' => auth()->id()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to generate Tax Exemption Certificate via Ministerial Review Service', [
                'request_id' => $request->id,
                'fo_number' => $sheet->fo_number,
                'user_id' => auth()->id(),
                'error_message' => $e->getMessage(),
                'error_file' => $e->getFile(),
                'error_line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Don't fail the entire process if certificate generation fails
            // Just log the error and continue
        }
    }
}

