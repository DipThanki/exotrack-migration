<?php

namespace App\Filament\Resources\FoSchedulingResource\Pages;

use App\Filament\Resources\FoSchedulingResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Notifications\Notification;
use Livewire\Attributes\Computed;
use App\Models\RequestTrack;
use App\Models\RequestMinisterialApproval;
use App\Models\Request;
use App\Models\Notification as DatabaseNotification;
use App\Services\MinisterialReviewService;
use App\Services\CertificateService;
use Illuminate\Support\Facades\Mail;
use App\Mail\StageChangeNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Services\FoSchedulingPdfService;

class ViewFoScheduling extends ViewRecord
{
    protected static string $resource = FoSchedulingResource::class;
    
    protected static string $view = 'filament.resources.fo-scheduling.view';

    public string $notes = '';
    public string $rejectionComment = '';
    public $selectedRequestId = null;
    public bool $showRejectionModal = false;
    public ?string $foSchedulingPdfFilename = null;

    protected function getHeaderActions(): array
    {
        $actions = [];

        // Single reactive action for Generate/Download FO Summary.
        // Using dynamic label/icon/color and a single action avoids Filament's
        // action caching from preventing the UI from updating without a full refresh.
        $actions[] = Actions\Action::make('foPdf')
            ->label(fn () => $this->foSchedulingPdfFilename
                ? (__('admin.download_fo_summary') ?? 'Download FO Summary')
                : (__('admin.generate_fo_summary') ?? 'Generate FO Summary'))
            ->icon(fn () => $this->foSchedulingPdfFilename ? 'heroicon-o-arrow-down-tray' : 'heroicon-o-document-plus')
            ->color(fn () => $this->foSchedulingPdfFilename ? 'success' : 'primary')
            ->action(function () {
                if ($this->foSchedulingPdfFilename) {
                    return $this->downloadFoSchedulingPdf();
                }

                $this->generateFoSchedulingPdf();
            });
        
        // Add Process button for Ministerial Review stage
        if ($this->record->processing_status === 'Ministerial Review' && $this->canReviewRequests()) {
            $actions[] = Actions\Action::make('process')
                ->label(__('admin.process') ?? 'Process')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('primary')
                ->action(function () {
                    $this->processRequests();
                });
        }
        
        return $actions;
    }

    public function mount($record): void
    {
        parent::mount($record);
        
        // Check if user has permission to view this FO
        $user = auth()->user();
        $canViewFO = $user->hasRole(['Super Admin', 'DTMF Delegation', 'Secretariat', 'Coordinator']);
        
        if (!$canViewFO) {
            abort(403, 'You do not have permission to view this FO scheduling sheet.');
        }
        
        // Eager load user relationships for displaying names
        $this->record->load(['notesAddedBy', 'validatedBy', 'preparedBy']);
        
        $this->notes = $this->record->notes ?? '';
        
        // Check if FO PDF exists
        $this->checkFoSchedulingPdfExists();
    }

    public function saveNotes(): void
    {
        $user = auth()->user();
        $canEditNotes = $user->hasRole(['Super Admin', 'Secretariat']);
        
        if (!$canEditNotes) {
            Notification::make()
                ->title(__('admin.access_denied') ?? 'Access Denied')
                ->body(__('admin.no_permission_edit_notes') ?? 'You do not have permission to edit notes.')
                ->danger()
                ->send();
            return;
        }
        
        // Validate that notes are not empty
        if (empty(trim($this->notes))) {
            Notification::make()
                ->title(__('admin.notes_required') ?? 'Notes Required')
                ->body(__('admin.add_explanatory_notes_before_saving') ?? 'Please add explanatory notes before saving.')
                ->warning()
                ->send();
            return;
        }
        
        try {
            \DB::transaction(function () use ($user) {
                $previousStatus = $this->record->processing_status;
                $newStatus = 'Coordinator Final Validation';
                
                // Update the FO scheduling sheet with notes, user info, and new status
                $this->record->update([
                    'notes' => $this->notes,
                    'notes_added_by_user_id' => $user->id,
                    'notes_added_at' => now(),
                    'processing_status' => $newStatus
                ]);
                
                // Get all requests associated with this FO
                $requests = $this->record->requests;
                
                // Update all associated requests' status to "Coordinator Final Validation"
                foreach ($requests as $request) {
                    $requestPreviousStatus = $request->current_status;
                    
                    // Update request status
                    $request->update([
                        'current_status' => $newStatus,
                        'sub_status' => 'in_progress'
                    ]);
                    
                    // Create tracking record for each request
                    RequestTrack::create([
                        'request_id' => $request->id,
                        'user_id' => $user->id,
                        'role' => $user->getRoleNames()->first(),
                        'status' => $newStatus,
                        'sub_status' => 'status_change',
                        'remarks' => 'Status updated to Coordinator Final Validation due to FO explanatory notes addition',
                        'comment' => 'FO ' . $this->record->fo_number . ' explanatory notes added by ' . $user->name,
                        'action_at' => now(),
                    ]);
                    
                    // Send consolidated email notification to request owner
                    try {
                        if ($request->user && $request->user->email) {
                            Mail::to($request->user->email)
                                ->send(new StageChangeNotification(
                                    $request, 
                                    $requestPreviousStatus, 
                                    $newStatus, 
                                    'Notes explicatives ajoutées au FO ' . $this->record->fo_number . '. Votre demande a été déplacée vers « Validation finale coordinateur ».'
                                ));
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to send notification email for request ' . $request->id . ': ' . $e->getMessage());
                    }
                    
                    // Create database notification for request owner
                    try {
                        if ($request->user) {
                            DatabaseNotification::create([
                                'user_id' => $request->user->id,
                                'from_user_id' => $user->id,
                                'push_type' => 1,
                                'title' => 'Request Status Updated',
                                'message' => "Your request has been moved to '{$newStatus}' due to FO explanatory notes addition.",
                                'read' => false,
                                'object_id' => $request->id,
                                'object_type' => 'request',
                                'extra' => json_encode([
                                    'previous_status' => $requestPreviousStatus,
                                    'new_status' => $newStatus,
                                    'fo_number' => $this->record->fo_number,
                                    'request_title' => $request->title ?? 'Request #' . $request->id
                                ])
                            ]);
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to create database notification for request ' . $request->id . ': ' . $e->getMessage());
                    }
                }
                
                \Log::info('FO status updated due to explanatory notes', [
                    'fo_number' => $this->record->fo_number,
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                    'user_id' => $user->id,
                    'affected_requests' => $requests->count()
                ]);
            });
            
            // Refresh the record to get updated data
            $this->record = $this->record->fresh(['requests.user']);
            
            Notification::make()
                ->title(__('admin.notes_saved_status_updated') ?? 'Notes Saved & Status Updated')
                ->body(__('admin.explanatory_notes_saved_fo_status_updated') ?? 'Explanatory notes have been saved and FO status updated to "Coordinator Final Validation". All associated requests have also been updated.')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Failed to save FO notes and update status: ' . $e->getMessage(), [
                'fo_id' => $this->record->id,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title(__('admin.error_saving_notes') ?? 'Error Saving Notes')
                ->body((__('admin.error_saving_notes_updating_status') ?? 'There was an error saving the notes and updating the status: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    public function sendToMinisterialReview(): void
    {
        $user = auth()->user();
        $canSendToMinisterial = $user->hasRole(['Super Admin', 'Coordinator']) && $this->record->processing_status === 'Coordinator Final Validation';
        
        if (!$canSendToMinisterial) {
            Notification::make()
                ->title(__('admin.access_denied') ?? 'Access Denied')
                ->body(__('admin.no_permission_send_fo_ministerial_review') ?? 'You do not have permission to send this FO to Ministerial Review.')
                ->danger()
                ->send();
            return;
        }
        
        try {
            \DB::transaction(function () use ($user) {
                $previousStatus = $this->record->processing_status;
                $newStatus = 'Ministerial Review';
                
                // Update the FO scheduling sheet status
                $this->record->update([
                    'processing_status' => $newStatus
                ]);
                
                // Initialize ministerial review workflow
                $service = new MinisterialReviewService();
                $service->initializeReview($this->record);
                
                // Get all requests associated with this FO
                $requests = $this->record->requests;
                
                // Update all associated requests' status to "Ministerial Review"
                foreach ($requests as $request) {
                    $requestPreviousStatus = $request->current_status;
                    
                    // Update request status
                    $request->update([
                        'current_status' => $newStatus,
                        'sub_status' => 'in_progress'
                    ]);
                    
                    // Create tracking record for each request
                    RequestTrack::create([
                        'request_id' => $request->id,
                        'user_id' => $user->id,
                        'role' => $user->getRoleNames()->first(),
                        'status' => $newStatus,
                        'sub_status' => 'status_change',
                        'remarks' => 'Status updated to Ministerial Review by Coordinator Final Validation',
                        'comment' => 'FO ' . $this->record->fo_number . ' sent to Ministerial Review by ' . $user->name,
                        'action_at' => now(),
                    ]);
                    
                    // Send email notification to request owner
                    try {
                        if ($request->user && $request->user->email) {
                            Mail::to($request->user->email)
                                ->send(new StageChangeNotification(
                                    $request, 
                                    $requestPreviousStatus, 
                                    $newStatus, 
                                    'Your request has been sent to Ministerial Review as part of FO ' . $this->record->fo_number . '.'
                                ));
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to send notification email for request ' . $request->id . ': ' . $e->getMessage());
                    }
                    
                    // Create database notification for request owner
                    try {
                        if ($request->user) {
                            DatabaseNotification::create([
                                'user_id' => $request->user->id,
                                'from_user_id' => $user->id,
                                'push_type' => 1,
                                'title' => 'Request Sent to Ministerial Review',
                                'message' => "Your request has been sent to Ministerial Review as part of FO {$this->record->fo_number}.",
                                'read' => false,
                                'object_id' => $request->id,
                                'object_type' => 'request',
                                'extra' => json_encode([
                                    'previous_status' => $requestPreviousStatus,
                                    'new_status' => $newStatus,
                                    'fo_number' => $this->record->fo_number,
                                    'request_title' => $request->title ?? 'Request #' . $request->id
                                ])
                            ]);
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to create database notification for request ' . $request->id . ': ' . $e->getMessage());
                    }
                }
                
                \Log::info('FO sent to Ministerial Review', [
                    'fo_number' => $this->record->fo_number,
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                    'user_id' => $user->id,
                    'affected_requests' => $requests->count()
                ]);
            });
            
            // Refresh the record to get updated data
            $this->record = $this->record->fresh(['requests.user']);
            
            Notification::make()
                ->title(__('admin.successfully_sent_ministerial_review') ?? 'Successfully Sent to Ministerial Review')
                ->body(str_replace('{fo_number}', $this->record->fo_number, __('admin.fo_and_requests_sent_ministerial_review') ?? 'FO {fo_number} and all associated requests have been sent to Ministerial Review.'))
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Failed to send FO to Ministerial Review: ' . $e->getMessage(), [
                'fo_id' => $this->record->id,
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title(__('admin.error_sending_ministerial_review') ?? 'Error Sending to Ministerial Review')
                ->body((__('admin.error_sending_fo_ministerial_review') ?? 'There was an error sending the FO to Ministerial Review: ') . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    protected function getViewData(): array
    {
        $record = $this->record;
        $allRequests = $record->requests()->with(['user', 'project', 'entities', 'ministerialApprovals'])->get();
        
        // Filter requests based on processing status and ministerial sub-status
        $requests = $this->filterRequestsForCurrentStage($allRequests);
        
        // Calculate totals by currency and authorities (using ALL requests in FO, not just filtered ones)
        $totalsByCurrency = [];
        
        foreach ($allRequests as $request) {
            $currency = $request->project->currency ?? 'DZD';
            
            // Initialize currency totals if not exists
            if (!isset($totalsByCurrency[$currency])) {
                $totalsByCurrency[$currency] = [
                    // Individual custom duties
                    'tva' => 0,
                    'droits_douane' => 0,
                    'taxes_dgrad' => 0,
                    'tva_importation' => 0,
                    // Authority totals
                    'dgi_total' => 0,     // DGI handles TVA + TVA à l'importation
                    'dgda_total' => 0,    // DGDA handles Droits de douane
                    'dgrad_total' => 0,   // DGRAD handles Taxes DGRAD à l'importation
                    'total' => 0
                ];
            }
            
            // Calculate amounts for this request using approved entities only
            // Group by both individual custom duties AND authorities
            $approvedEntities = $request->entities->where('status', 'approved');
            
            // Individual custom duties amounts - use tax_amount instead of quantity * unit_price
            $tvaAmount = $approvedEntities->where('custom_duties', 'TVA')->sum(fn($entity) => $entity->tax_amount ?: 0);
            $droitsDouaneAmount = $approvedEntities->where('custom_duties', 'Droits de douane')->sum(fn($entity) => $entity->tax_amount ?: 0);
            $taxesDgradAmount = $approvedEntities->where('custom_duties', 'Taxes DGRAD à l\'importation')->sum(fn($entity) => $entity->tax_amount ?: 0);
            $tvaImportationAmount = $approvedEntities->where('custom_duties', 'TVA à l\'importation')->sum(fn($entity) => $entity->tax_amount ?: 0);
            
            // Authority totals (grouped custom duties)
            $dgiAmount = $tvaAmount + $tvaImportationAmount; // DGI handles TVA + TVA à l'importation
            $dgdaAmount = $droitsDouaneAmount; // DGDA handles Droits de douane
            $dgradAmount = $taxesDgradAmount; // DGRAD handles Taxes DGRAD à l'importation
            
            $requestTotal = $dgiAmount + $dgdaAmount + $dgradAmount;
            
            // Add to currency totals - individual custom duties
            $totalsByCurrency[$currency]['tva'] += $tvaAmount;
            $totalsByCurrency[$currency]['droits_douane'] += $droitsDouaneAmount;
            $totalsByCurrency[$currency]['taxes_dgrad'] += $taxesDgradAmount;
            $totalsByCurrency[$currency]['tva_importation'] += $tvaImportationAmount;
            
            // Add to currency totals - authority totals
            $totalsByCurrency[$currency]['dgi_total'] += $dgiAmount;
            $totalsByCurrency[$currency]['dgda_total'] += $dgdaAmount;
            $totalsByCurrency[$currency]['dgrad_total'] += $dgradAmount;
            $totalsByCurrency[$currency]['total'] += $requestTotal;
        }
        
        // Calculate legacy totals for backward compatibility (sum of all currencies)
        $dgi_total = array_sum(array_column($totalsByCurrency, 'dgi_total'));
        $dgda_total = array_sum(array_column($totalsByCurrency, 'dgda_total'));
        $dgrad_total = array_sum(array_column($totalsByCurrency, 'dgrad_total'));
        $total_amount = array_sum(array_column($totalsByCurrency, 'total'));
        
        return [
            'record' => $record,
            'requests' => $requests,
            'totals_by_currency' => $totalsByCurrency,
            'dgi_total' => $dgi_total,
            'dgda_total' => $dgda_total,
            'dgrad_total' => $dgrad_total,
            'total_amount' => $total_amount,
        ];
    }
    
    protected function filterRequestsForCurrentStage($allRequests)
    {
        $visibleRequests = collect();
        $processingStatus = $this->record->processing_status;
        $subStatus = $this->record->ministerial_sub_status;

        if ($processingStatus === 'Title Generation') {
            // Only show approved requests at the Title Generation stage
            $visibleRequests = $allRequests->filter(function ($request) {
                return $request->ministerialApprovals->every(fn($approval) => $approval->status === 'approved');
            });
        } else if ($processingStatus === 'Ministerial Review') {
            // Show requests based on current sub-status
            switch ($subStatus) {
                case 'Fiscal Advisor Review':
                    $visibleRequests = $allRequests->filter(function ($request) {
                        return !$request->ministerialApprovals->contains(
                            fn ($approval) => $approval->status === 'rejected' &&
                                $approval->reviewer_type === 'fiscal_advisor'
                        );
                    });
                    break;
                case 'Chief of Staff Review':
                    $visibleRequests = $allRequests->filter(function ($request) {
                        return $request->ministerialApprovals->contains(
                            fn ($approval) => $approval->status === 'approved' &&
                                $approval->reviewer_type === 'fiscal_advisor'
                        );
                    });
                    break;
                case 'Minister of Finance Review':
                    $visibleRequests = $allRequests->filter(function ($request) {
                        return $request->ministerialApprovals->contains(
                            fn ($approval) => $approval->status === 'approved' &&
                                $approval->reviewer_type === 'chief_of_staff'
                        );
                    });
                    break;
                default:
                    $visibleRequests = $allRequests;
                    break;
            }
        } else {
            // For other statuses, show all requests
            $visibleRequests = $allRequests;
        }

        return $visibleRequests;
    }
    
    public function approveRequest($requestId)
    {
        $reviewerType = $this->getReviewerType();
        
        // For Super Admin, get the current reviewer type based on sub-status
        if ($reviewerType === 'super_admin') {
            $currentSubStatus = $this->record->ministerial_sub_status;
            $reviewerType = match($currentSubStatus) {
                'Fiscal Advisor Review' => 'fiscal_advisor',
                'Chief of Staff Review' => 'chief_of_staff',
                'Minister of Finance Review' => 'minister_of_finance',
                default => null
            };
        }
        
        if (!$reviewerType) {
            Notification::make()
                ->title(__('admin.error') ?? 'Error')
                ->body(__('admin.unable_determine_reviewer_type') ?? 'Unable to determine reviewer type. FO Status: ' . $this->record->processing_status . ', Sub-status: ' . ($this->record->ministerial_sub_status ?? 'null') . ', User role: ' . auth()->user()->getRoleNames()->first())
                ->danger()
                ->send();
            return;
        }
        
        $approval = RequestMinisterialApproval::where('scheduling_sheet_id', $this->record->id)
            ->where('request_id', $requestId)
            ->where('reviewer_type', $reviewerType)
            ->first();

        if (!$approval) {
            Notification::make()
                ->title(__('admin.no_approval_record') ?? 'No Approval Record')
                ->body(__('admin.no_ministerial_approval_record_found') ?? "No ministerial approval record found for request ID: {$requestId} and reviewer type: {$reviewerType}")
                ->warning()
                ->send();
            return;
        }

        if ($approval->status !== 'pending') {
            Notification::make()
                ->title(__('admin.already_processed') ?? 'Already Processed')
                ->body(__('admin.request_already_processed') ?? "This request has already been {$approval->status}.")
                ->warning()
                ->send();
            return;
        }

        try {
            $service = new MinisterialReviewService();
            $service->handleReview($approval, 'approved');
            
            Notification::make()
                ->title(__('admin.request_approved_successfully') ?? 'Request Approved Successfully')
                ->body(__('admin.request_approved_fo_status_updated') ?? 'Request has been approved and FO status may have been updated.')
                ->success()
                ->send();
                
            // Refresh the record to get updated data
            $this->record = $this->record->fresh(['requests.ministerialApprovals']);
                
        } catch (\Exception $e) {
            \Log::error('Approval error: ' . $e->getMessage(), [
                'request_id' => $requestId,
                'reviewer_type' => $reviewerType,
                'approval_id' => $approval->id ?? null
            ]);
            
            Notification::make()
                ->title(__('admin.approval_error') ?? 'Approval Error')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    public function rejectRequest($requestId, $comment = null)
    {
        $reviewerType = $this->getReviewerType();
        
        // For Super Admin, get the current reviewer type based on sub-status
        if ($reviewerType === 'super_admin') {
            $currentSubStatus = $this->record->ministerial_sub_status;
            $reviewerType = match($currentSubStatus) {
                'Fiscal Advisor Review' => 'fiscal_advisor',
                'Chief of Staff Review' => 'chief_of_staff',
                'Minister of Finance Review' => 'minister_of_finance',
                default => null
            };
        }
        
        if (!$reviewerType) {
            Notification::make()
                ->title(__('admin.error') ?? 'Error')
                ->body(__('admin.unable_determine_reviewer_type') ?? 'Unable to determine reviewer type.')
                ->danger()
                ->send();
            return;
        }
        
        $approval = RequestMinisterialApproval::where('scheduling_sheet_id', $this->record->id)
            ->where('request_id', $requestId)
            ->where('reviewer_type', $reviewerType)
            ->first();

        if ($approval && $approval->status === 'pending') {
            try {
                $service = new MinisterialReviewService();
                $service->handleReview($approval, 'rejected', $comment);
                
                Notification::make()
                ->title(__('admin.request_rejected') ?? 'Request Rejected')
                ->body(__('admin.request_has_been_rejected') ?? 'Request has been rejected.')
                    ->warning()
                    ->send();
                    
                // Refresh the record to get updated data
                $this->record = $this->record->fresh(['requests.ministerialApprovals']);
                    
            } catch (\Exception $e) {
                Notification::make()
                    ->title(__('admin.rejection_error') ?? 'Rejection Error')
                    ->body($e->getMessage())
                    ->danger()
                    ->send();
            }
        }
    }

    public function processRequests()
    {
        $currentReviewerType = $this->getReviewerType();
        
        // For Super Admin, get the current reviewer type based on sub-status
        if ($currentReviewerType === 'super_admin') {
            $currentSubStatus = $this->record->ministerial_sub_status;
            $currentReviewerType = match($currentSubStatus) {
                'Fiscal Advisor Review' => 'fiscal_advisor',
                'Chief of Staff Review' => 'chief_of_staff', 
                'Minister of Finance Review' => 'minister_of_finance',
                default => null
            };
        }
        
        if (!$currentReviewerType) {
            Notification::make()
                ->title(__('admin.error') ?? 'Error')
                ->body(__('admin.unable_determine_reviewer_type') ?? 'Unable to determine current reviewer type.')
                ->danger()
                ->send();
            return;
        }

        $requests = $this->record->requests;
        $allProcessed = true;
        $approvedCount = 0;
        $rejectedCount = 0;

        foreach ($requests as $request) {
            $approval = $request->ministerialApprovals
                ->where('reviewer_type', $currentReviewerType)
                ->first();

            if ($approval && $approval->status === 'pending') {
                $allProcessed = false;
                break;
            } elseif ($approval && $approval->status === 'approved') {
                $approvedCount++;
            } elseif ($approval && $approval->status === 'rejected') {
                $rejectedCount++;
            }
        }

        if ($allProcessed) {
            // Move to next stage
            $service = new MinisterialReviewService();
            $nextStage = $service->determineNextStage($this->record);
            $this->record->update(['ministerial_sub_status' => $nextStage]);

            if (!$nextStage) {
                $this->record->update(['processing_status' => 'Title Generation']);
                
                // SYNCHRONIZATION FIX: Update all approved requests to "Title Generation"
                $this->updateApprovedRequestsToTitleGeneration();
            }

            $message = "All requests have been processed. {$approvedCount} approved";
            if ($rejectedCount > 0) {
                $message .= ", {$rejectedCount} rejected";
            }
            $message .= ". The FO has been moved to the next stage.";
            
            if ($rejectedCount > 0) {
                $message .= " Note: Rejected requests will not appear in subsequent review stages.";
            }

            Notification::make()
                ->title(__('admin.requests_processed') ?? 'Requests Processed')
                ->body($message)
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title(__('admin.requests_not_fully_processed') ?? 'Requests Not Fully Processed')
                ->body(__('admin.ensure_all_requests_processed') ?? 'Please ensure all requests are either approved or rejected before proceeding.')
                ->warning()
                ->send();
        }
    }
    
    public function bulkApproveRequests()
    {
        $reviewerType = $this->getReviewerType();
        
        // For Super Admin, get the current reviewer type based on sub-status
        if ($reviewerType === 'super_admin') {
            $currentSubStatus = $this->record->ministerial_sub_status;
            $reviewerType = match($currentSubStatus) {
                'Fiscal Advisor Review' => 'fiscal_advisor',
                'Chief of Staff Review' => 'chief_of_staff',
                'Minister of Finance Review' => 'minister_of_finance',
                default => null
            };
        }
        
        if (!$reviewerType) {
            Notification::make()
                ->title(__('admin.error') ?? 'Error')
                ->body(__('admin.unable_determine_reviewer_type') ?? 'Unable to determine reviewer type.')
                ->danger()
                ->send();
            return;
        }
        
        $approvals = RequestMinisterialApproval::where('scheduling_sheet_id', $this->record->id)
            ->where('reviewer_type', $reviewerType)
            ->where('status', 'pending')
            ->get();

        $count = 0;
        foreach ($approvals as $approval) {
            try {
                $service = new MinisterialReviewService();
                $service->handleReview($approval, 'approved');
                $count++;
            } catch (\Exception $e) {
                \Log::error('Failed to approve request ' . $approval->request_id . ': ' . $e->getMessage());
            }
        }
        
        Notification::make()
            ->title(__('admin.bulk_approval_complete') ?? 'Bulk Approval Complete')
            ->body("$count " . (__('admin.requests_have_been_approved') ?? 'requests have been approved.'))
            ->success()
            ->send();
            
        // Refresh the record to get updated data
        $this->record = $this->record->fresh(['requests.ministerialApprovals']);
    }
    
    public function openRejectionModal($requestId)
    {
        $this->selectedRequestId = $requestId;
        $this->rejectionComment = '';
        $this->showRejectionModal = true;
    }
    
    public function closeRejectionModal()
    {
        $this->showRejectionModal = false;
        $this->selectedRequestId = null;
        $this->rejectionComment = '';
    }
    
    public function submitRejection()
    {
        if (empty(trim($this->rejectionComment))) {
            Notification::make()
                ->title(__('admin.comment_required') ?? 'Comment Required')
                ->body(__('admin.provide_comment_for_rejection') ?? 'Please provide a comment for rejection.')
                ->warning()
                ->send();
            return;
        }
        
        $this->rejectRequest($this->selectedRequestId, $this->rejectionComment);
        $this->closeRejectionModal();
    }
    
    protected function getReviewerType()
    {
        $user = auth()->user();
        
        // For Super Admin and Admin, determine reviewer type based on current ministerial sub-status
        if ($user->hasRole(['Super Admin', 'Admin'])) {
            $currentSubStatus = $this->record->ministerial_sub_status;
            return match($currentSubStatus) {
                'Fiscal Advisor Review' => 'fiscal_advisor',
                'Chief of Staff Review' => 'chief_of_staff',
                'Minister of Finance Review' => 'minister_of_finance',
                default => 'fiscal_advisor' // Default to fiscal_advisor if no sub-status
            };
        } elseif ($user->hasRole(['Fiscal Advisor'])) {
            return 'fiscal_advisor';
        } elseif ($user->hasRole(['Chief of Staff'])) {
            return 'chief_of_staff';
        } elseif ($user->hasRole(['Minister of Finance'])) {
            return 'minister_of_finance';
        }
        
        return null;
    }
    
    public function canReviewRequests()
    {
        $user = auth()->user();
        
        // Super Admin and Admin can always review
        if ($user->hasRole(['Super Admin', 'Admin'])) {
            return $this->record->processing_status === 'Ministerial Review';
        }
        
        $reviewerType = $this->getReviewerType();
        
        if (!$reviewerType) {
            return false;
        }
        
        // Check if the FO is in ministerial review and matches current reviewer's sub-status
        if ($this->record->processing_status !== 'Ministerial Review') {
            return false;
        }
        
        $currentSubStatus = $this->record->ministerial_sub_status;
        
        return match($reviewerType) {
            'fiscal_advisor' => $currentSubStatus === 'Fiscal Advisor Review',
            'chief_of_staff' => $currentSubStatus === 'Chief of Staff Review',
            'minister_of_finance' => $currentSubStatus === 'Minister of Finance Review',
            default => false
        };
    }
    
    /**
     * Helper method to update approved requests to Title Generation status
     * Used when FO completes ministerial review
     */
    private function updateApprovedRequestsToTitleGeneration()
    {
        $user = auth()->user();
        
        // Get all requests that were approved through all ministerial stages
        $approvedRequests = $this->record->requests()->whereHas('ministerialApprovals', function($query) {
            $query->where('scheduling_sheet_id', $this->record->id)
                  ->where('reviewer_type', 'minister_of_finance')
                  ->where('status', 'approved');
        })->get();

        foreach ($approvedRequests as $request) {
            // Only update if the request hasn't been rejected in any stage
            $hasRejections = $request->ministerialApprovals()
                ->where('scheduling_sheet_id', $this->record->id)
                ->where('status', 'rejected')
                ->exists();

            if (!$hasRejections) {
                $previousStatus = $request->current_status;
                
                $request->update([
                    'current_status' => 'Title Generation',
                    'sub_status' => 'in_progress'
                ]);

                // Create request track record for audit trail
                RequestTrack::create([
                    'request_id' => $request->id,
                    'user_id' => $user->id,
                    'role' => $user->getRoleNames()->first() ?? 'System',
                    'status' => 'Title Generation',
                    'sub_status' => 'status_change',
                    'remarks' => 'Automatically moved to Title Generation after completing Ministerial Review validation',
                    'comment' => 'FO ' . $this->record->fo_number . ' - All ministerial approvals completed and validated successfully',
                    'action_at' => now(),
                ]);
                
                // Generate Tax Exemption Certificate when moving to Title Generation
                $this->generateTaxExemptionCertificate($request);
                
                // Send email notification to request owner
                try {
                    if ($request->user && $request->user->email) {
                        Mail::to($request->user->email)
                            ->send(new StageChangeNotification(
                                $request, 
                                $previousStatus, 
                                'Title Generation', 
                                'Your request has been moved to Title Generation after completing Ministerial Review validation.'
                            ));
                    }
                } catch (\Exception $e) {
                    \Log::error('Failed to send notification email for request ' . $request->id . ': ' . $e->getMessage());
                }
            }
        }
        
        \Log::info('Updated approved requests to Title Generation via validation', [
            'fo_number' => $this->record->fo_number,
            'approved_requests_count' => $approvedRequests->count(),
            'user_id' => $user->id
        ]);
    }
    
    /**
     * Generate Tax Exemption Certificate for a request
     */
    private function generateTaxExemptionCertificate($request): void
    {
        try {
            \Log::info('Starting certificate generation via FO processing', [
                'request_id' => $request->id,
                'fo_number' => $this->record->fo_number,
                'request_status' => $request->current_status,
                'user_id' => auth()->id()
            ]);
            
            $certificateService = new CertificateService();
            
            // Ensure request has necessary relationships loaded
            $request->load(['project', 'user', 'entities']);
            
            // Debug: Check if relationships are loaded
            \Log::info('Relationships loaded for certificate generation via FO processing', [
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
            
            \Log::info('Tax Exemption Certificate generated successfully via FO processing', [
                'request_id' => $request->id,
                'fo_number' => $this->record->fo_number,
                'filename' => $filename,
                'file_path' => $filePath,
                'file_exists' => $fileExists,
                'file_size' => $fileExists ? filesize($filePath) : 0,
                'user_id' => auth()->id()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to generate Tax Exemption Certificate via FO processing', [
                'request_id' => $request->id,
                'fo_number' => $this->record->fo_number,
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
    
    /**
     * Check if FO PDF exists
     */
    private function checkFoSchedulingPdfExists(): void
    {
        $foSchedulingPdfService = new FoSchedulingPdfService();
        $this->foSchedulingPdfFilename = $foSchedulingPdfService->checkFoPdfExists($this->record);
    }
    
    /**
     * Generate FO Scheduling PDF
     */
    public function generateFoSchedulingPdf(): void
    {
        try {
            $foSchedulingPdfService = new FoSchedulingPdfService();
            
            \Log::info('Starting FO Scheduling PDF generation', [
                'fo_number' => $this->record->fo_number,
                'user_id' => auth()->id(),
                'requests_count' => $this->record->requests->count()
            ]);
            
            $filename = $foSchedulingPdfService->generateFoPdf($this->record);
            $this->foSchedulingPdfFilename = $filename;
            
            \Log::info('FO Scheduling PDF generated successfully', [
                'fo_number' => $this->record->fo_number,
                'filename' => $filename,
                'user_id' => auth()->id()
            ]);
            
            Notification::make()
                ->title('FO PDF généré avec succès !')
                ->body('Le PDF d\'ordonnancement FO a été généré automatiquement et est maintenant disponible au téléchargement.')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Failed to generate FO Scheduling PDF: ' . $e->getMessage(), [
                'fo_number' => $this->record->fo_number,
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title('Échec de la génération du PDF FO')
                ->body('Une erreur s\'est produite lors de la génération du PDF : ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    /**
     * View FO Scheduling PDF
     */
    public function viewFoSchedulingPdf(): void
    {
        if ($this->foSchedulingPdfFilename && Storage::disk('public')->exists('Downloads/' . $this->foSchedulingPdfFilename)) {
            $url = Storage::disk('public')->url('Downloads/' . $this->foSchedulingPdfFilename);
            $this->dispatch('open-url', url: $url);
        } else {
            Notification::make()
                ->title('PDF FO introuvable')
                ->body('Le fichier PDF FO n\'a pas pu être trouvé.')
                ->warning()
                ->send();
        }
    }
    
    /**
     * Download FO Scheduling PDF
     */
    public function downloadFoSchedulingPdf()
    {
        if ($this->foSchedulingPdfFilename && Storage::disk('public')->exists('Downloads/' . $this->foSchedulingPdfFilename)) {
            return Storage::disk('public')->download(
                'Downloads/' . $this->foSchedulingPdfFilename, 
                'FO_Scheduling_' . $this->record->fo_number . '.pdf'
            );
        } else {
            Notification::make()
                ->title('PDF FO introuvable')
                ->body('Le fichier PDF FO n\'a pas pu être trouvé.')
                ->warning()
                ->send();
        }
    }

}
