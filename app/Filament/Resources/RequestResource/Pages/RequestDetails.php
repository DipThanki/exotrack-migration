<?php

namespace App\Filament\Resources\RequestResource\Pages;

use Filament\Resources\Pages\Page;
use App\Models\Request;
use App\Models\Project;
use App\Models\RequestTrack;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Config\RequestFlow;
use App\Mail\StageChangeNotification;
use App\Models\Notification as DatabaseNotification;
use App\Services\EmailNotificationService;
use App\Models\User;
use App\Models\SchedulingSheet;
use App\Services\SchedulingSheetService;
use App\Services\CertificateService;
use App\Services\RequestWorkflowService;
use App\Services\SignatureService;
use App\Services\RequestFlowCache;
use App\Services\StageAccessControlService;
use App\Services\CalculationNotesService;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;

class RequestDetails extends Page implements HasForms, HasActions
{
    use WithFileUploads, InteractsWithForms, InteractsWithActions;
    
    protected static string $resource = \App\Filament\Resources\RequestResource::class;

    protected static string $view = 'vendor.filament.pages.request-details';

    public Request $request;
    public Project $project;
    public string $comment = '';
    public string $selectedAction = 'approve'; // Default action
    public bool $additionalInfoRequested = false;
    private array $flow;
    public ?string $certificateFilename = null;
    public ?string $calculationSummaryFilename = null;
    
    // Cache properties for performance optimization
    private $cachedLatestTrack = null;
    private $cachedStageColor = null;
    private $cachedSubStatus = null;

    public function boot(): void
    {
        $this->flow = config('request-flow.flow');
    }

    public function mount(int|string $record): void
    {
        // Eager load all relationships needed for the view to minimize database queries
        $this->request = Request::with([
            'project.all_files:id,original_name,file,object_id,object_type', 
            'contract:id,currency,amount,signed_by,organization,name,reference',
            'user:id,name,email',
            'entities:id,request_id,label,quantity,unit,unit_price,total,tax_rate,tax_amount,vat_included,custom_duties,status',
            'tracks' => function($query) {
                $query->select('id', 'request_id', 'user_id', 'role', 'status', 'sub_status', 'remarks', 'comment', 'created_at', 'action_at')
                      ->orderBy('created_at', 'desc')
                      ->limit(10); // Only load recent tracks for performance
            },
            'addresses:id,country,providence,city,municipality'
        ])->findOrFail($record);
        
        // Cache the project reference for direct access
        $this->project = $this->request->project;
        
        // Cache latest track for sub-status calculations
        $this->cachedLatestTrack = $this->request->tracks->first();
        
        // Set appropriate default action based on current status
        $this->setDefaultActionForCurrentStatus();
        
        // Check if certificate exists
        $this->checkCertificateExists();
        
        // Check if calculation summary exists
        $this->checkCalculationSummaryExists();
    }
    
    private function setDefaultActionForCurrentStatus(): void
    {
        $currentStatus = $this->request->current_status ?? 'Secretariat Review';
        $step = RequestFlowCache::getStep($currentStatus);
        $decisionPoints = RequestFlowCache::getDecisionPoints();
        
        if ($step && isset($step['decision_based']) && $step['decision_based']) {
            // For decision-based stages, use first available decision point
            if (isset($decisionPoints[$currentStatus])) {
                $this->selectedAction = array_keys($decisionPoints[$currentStatus])[0];
            } else {
                $this->selectedAction = 'approve';
            }
        } else {
            // For non-decision-based stages, use 'process'
            $this->selectedAction = 'process';
        }
    }

    public function sendToFinancial(): void
    {
        $user = auth()->user();

        if (!$user->hasRole('Secretariat')) {
            Notification::make()
                ->title('Accès refusé : Vous n`êtes pas autorisé à effectuer cette action.')
                ->danger()
                ->send();
            return;
        }
        $this->request->update([
            'current_status' => 'DTMF Consolidates Summary',
        ]);

        RequestTrack::create([
            'request_id' => $this->request->id,
            'user_id' => $user->id,
            'role' => $user->getRoleNames()->first(),
            'status' => 'Sent to Financial Assistant',
            'remarks' => 'Demande déplacée du Secrétariat vers l\'Assistant Financier',
            'action_at' => now(),
        ]);
        DatabaseNotification::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'user_id' => $this->request->user->id,
            'from_user_id' => $user->id,
            'push_type' => 1,
            'title' => 'Statut de la demande mis à jour',
            'message' => "Votre demande a été déplacée de « Brouillon » à « Résumé consolidé DTMF",
            'read' => false,
            'object_id' => $this->request->id,
            'object_type' => 'request',
            'extra' => json_encode([
                'previous_status' => 'Draft',
                'new_status' => 'DTMF Consolidates Summary',
                'request_title' => $this->request->title ?? 'Request #' . $this->request->id
            ])
        ]);

        Notification::make()
            ->title('Demande envoyée avec succès à`Assistant Financier.')
            ->success()
            ->send();
    }


    public function rejectRequest(): void
    {
        $user = auth()->user();
        $previousStatus = $this->request->current_status;
        $comment = $this->comment;

        $this->request->update(['current_status' => 'Rejected']);

        RequestTrack::create([
            'request_id' => $this->request->id,
            'user_id' => $user->id,
            'role' => $user->getRoleNames()->first(),
            'status' => 'Rejected',
            'remarks' => 'Demande rejetée',
            'comment' => $comment,
            'action_at' => now(),
        ]);

        // Refresh request with updated relationships
        $this->request = $this->request->fresh(['user', 'tracks', 'project']);

        // Send consolidated email and notifications
        $this->sendWorkflowNotifications($previousStatus, 'Rejected', 'reject', $comment);

        // Create database notification for rejection
        try {
            if ($this->request->user) {
                DatabaseNotification::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'user_id' => $this->request->user->id,
                    'from_user_id' => $user->id,
                    'push_type' => 1,
                    'title' => 'Demande rejetée',
                    'message' => "Votre demande a été rejetée.",
                    'read' => false,
                    'object_id' => $this->request->id,
                    'object_type' => 'request',
                    'extra' => json_encode([
                        'previous_status' => $previousStatus,
                        'new_status' => 'Rejected',
                        'comment' => $comment,
                        'request_title' => $this->request->title ?? 'Request #' . $this->request->id
                    ])
                ]);
            }
        } catch (\Exception $e) {
            // Log notification error but don't fail the request update
            \Log::error('Failed to create database notification: ' . $e->getMessage());
        }

        // Clear comment after processing
        $this->comment = '';

        Notification::make()
            ->title(__('admin.request_rejected_email_sent'))
            ->danger()
            ->send();
    }

    public function rejectProject(): void
    {
        $user = auth()->user();
        $previousStatus = $this->request->current_status;
        $comment = $this->comment;

        if (!$user->hasRole('Secretariat')) {
            Notification::make()
                ->title('Accès refusé : Vous n`êtes pas autorisé à effectuer cette action.')
                ->danger()
                ->send();
            return;
        }

        $this->request->update([
            'current_status' => 'Rejected',
        ]);

        RequestTrack::create([
            'request_id' => $this->request->id,
            'user_id' => $user->id,
            'role' => $user->getRoleNames()->first(),
            'status' => 'Rejected',
            'remarks' => 'Demande rejetée par le Secrétariat',
            'comment' => $comment,
            'action_at' => now(),
        ]);
        
        DatabaseNotification::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'user_id' => $this->request->user->id,
            'from_user_id' => $user->id,
            'push_type' => 1,
            'title' => 'Demande rejetée',
            'message' => "Votre demande a été rejetée.",
            'read' => false,
            'object_id' => $this->request->id,
            'object_type' => 'request',
            'extra' => json_encode([
                'previous_status' => $previousStatus,
                'new_status' => 'Rejected',
                'comment' => $comment,
                'request_title' => $this->request->title ?? 'Request #' . $this->request->id
            ])
        ]);

        // Clear comment after processing
        $this->comment = '';

        Notification::make()
            ->title('Demande rejetée avec succès.')
            ->success()
            ->send();
    }

    public bool $showModal = false;

    public function openModal()
    {
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
    }

    // Entity management properties
    public $editingEntityId = null;
    public $editingEntity = [];
    public $showEditModal = false;

    /**
     * Define the actions available on this page
     */
    protected function getActions(): array
    {
        return [
            \Filament\Actions\Action::make('uploadDocument')
                ->label(__('admin.upload_documents'))
                ->icon('heroicon-o-document-arrow-up')
                ->color('primary')
                ->visible(fn() => $this->canCurrentUserUpload())
                ->form([
                    TextInput::make('title')
                        ->label(__('admin.title'))
                        ->required()
                        ->maxLength(255),
                    
                    Textarea::make('description')
                        ->label(__('admin.description'))
                        ->rows(3)
                        ->maxLength(1000)
                        ->helperText(__('admin.optional_description')),
                    
                    FileUpload::make('file')
                        ->label(__('admin.file'))
                        ->required()
                        ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/jpg', 'image/png'])
                        ->maxSize(10240) // 10MB
                        ->helperText(__('admin.supported_formats') . ': PDF, DOC, DOCX, JPG, JPEG, PNG (Max: 10MB)')
                        ->disk(config('constants.upload_type', 's3'))
                        ->directory(config('constants.upload_paths.user_profiles', 'documents'))
                        ->visibility('private')
                ])
                ->action(function (array $data): void {
                    try {
                        // Create the document record
                        \App\Models\Document::create([
                            'file_path' => $data['file'],
                            'title' => $data['title'],
                            'description' => $data['description'] ?? null,
                            'request_id' => $this->request->id,
                            'user_id' => auth()->id(),
                        ]);

                        // Refresh the request to get updated documents
                        $this->request = $this->request->fresh(['documents.user']);
                        
                        Notification::make()
                            ->title('Document téléversé avec succès !')
                            ->success()
                            ->send();
                            
                    } catch (\Exception $e) {
                        \Log::error('Document upload error: ' . $e->getMessage(), [
                            'user_id' => auth()->id(),
                            'request_id' => $this->request->id,
                            'trace' => $e->getTraceAsString()
                        ]);
                        
                        Notification::make()
                            ->title('Échec du téléversement : ' . $e->getMessage())
                            ->danger()
                            ->send();
                    }
                })
                ->modalHeading(__('admin.upload_document_btn'))
                ->modalDescription(__('admin.please_upload_relevant_documents'))
                ->modalSubmitActionLabel(__('admin.upload_document_btn'))
        ];
    }

    /**
     * Check if current user can upload documents
     */
    private function canCurrentUserUpload(): bool
    {
        $user = auth()->user();
        $currentStatus = $this->request->current_status ?? 'Secretariat Review';

        // Allow upload for Super Admin always
        if ($user->hasRole('Super Admin')) {
            return true;
        }
        // Allow upload for specific roles based on current stage
        elseif ($currentStatus === 'Secretariat Review' && $user->hasRole('Secretariat')) {
            return true;
        }
        elseif ($currentStatus === 'Coordinator Review' && $user->hasRole('Coordinator')) {
            return true;
        }
        elseif ($currentStatus === 'Financial Review' && $user->hasRole('Financial Authorities')) {
            return true;
        }
        elseif ($currentStatus === 'FO Preparation' && $user->hasRole('DTMF Delegation')) {
            return true;
        }
        elseif ($currentStatus === 'Transmission to Secretariat' && $user->hasRole('Secretariat')) {
            return true;
        }
        elseif ($currentStatus === 'Coordinator Final Validation' && $user->hasRole('Coordinator')) {
            return true;
        }
        elseif ($currentStatus === 'Ministerial Review' && $user->hasRole('Minister of Finance')) {
            return true;
        }
        elseif ($currentStatus === 'Title Generation' && $user->hasRole('DTMF Director')) {
            return true;
        }
        elseif ($currentStatus === 'Calculation Notes Transmission' && $user->hasRole(['Admin', 'Secretariat'])) {
            return true;
        }

        return false;
    }

    public function processAction(): void
    {
        $user = auth()->user();
        $currentStatus = $this->request->current_status ?? 'Secretariat Verification';
        $comment = trim($this->comment);
        
        // Check stage-based access control first
        if (!$this->canUserPerformActionsOnCurrentStage()) {
            Notification::make()
                ->title(__('admin.access_denied'))
                ->body(__('admin.access_denied_stage'))
                ->danger()
                ->send();
            return;
        }
        
        // Validate comment is required for all actions now
        if (empty($comment)) {
            Notification::make()
                ->title('Un commentaire est requis pour cette action')
                ->danger()
                ->send();
            return;
        }
        
        // Get flow configuration
        $flow = config('request-flow.flow');
        $step = $flow[$currentStatus] ?? null;
        $decisionPoints = config('request-flow.decision_points');
        
        // Check permissions
        if (!$step) {
            Notification::make()->title('Étape invalide :: ' . $currentStatus)->danger()->send();
            return;
        }
        
        // Special handling for Calculation Notes Transmission - allow both Admin and Secretariat
        $hasPermission = false;
        if ($currentStatus === 'Calculation Notes Transmission') {
            $hasPermission = $user->hasRole(['Admin', 'Secretariat', 'Super Admin']);
        } else {
            $hasPermission = $user->hasRole($step['role']) || $user->hasRole('Super Admin');
        }
        
        if (!$hasPermission) {
            Notification::make()->title('Action non autorisée')->danger()->send();
            return;
        }
        
        // Check if request can proceed based on entity statuses
        if (in_array($this->selectedAction, ['approve', 'validate', 'process'])) {
            $workflowService = new RequestWorkflowService();
            $newStatus = isset($step['next_status']) ? $step['next_status'] : $currentStatus;
            $validation = $workflowService->validateStageTransition($this->request, $newStatus);
            
            if (!$validation['valid']) {
                Notification::make()
                    ->title('Impossible de poursuivre cette action')
                    ->body($validation['message'])
                    ->danger()
                    ->send();
                return;
            }
        }
        
        $previousStatus = $currentStatus;
        
        // Handle decision-based flows
        if (isset($step['decision_based']) && $step['decision_based']) {
            // For decision-based steps, check available actions for current stage
            $availableActions = $step['available_actions'] ?? [];
            
            if (!in_array($this->selectedAction, $availableActions)) {
                Notification::make()
                    ->title('Action non valide : ' . $this->selectedAction . ' not available for ' . $currentStatus)
                    ->danger()
                    ->send();
                return;
            }
            
            // Handle different actions
            if (in_array($this->selectedAction, ['approve', 'validate'])) {
                // Move to next stage
                $newStatus = $step['next_status'];
                $subStatus = 'in_progress'; // Next stage starts with in_progress
                $actionRemarks = 'Demande déplacée vers l\'étape ' . $newStatus;
            } elseif ($this->selectedAction === 'reject') {
                // Stay in current stage with rejected sub-status
                $newStatus = $currentStatus;
                $subStatus = 'rejected';
                $actionRemarks = 'Demande rejetée à l\'étape ' . $currentStatus;
                $this->additionalInfoRequested = false;
            } elseif ($this->selectedAction === 'request_info') {
                // Stay in current stage with request_info sub-status
                $newStatus = $currentStatus;
                $subStatus = 'request_info';
                $actionRemarks = 'Informations supplémentaires demandées à l\'étape ' . $currentStatus;
                $this->additionalInfoRequested = true;
            } elseif ($this->selectedAction === 'adjust_reject') {
                // For Financial Review - stay in stage with rejected sub-status
                $newStatus = $currentStatus;
                $subStatus = 'rejected';
                $actionRemarks = 'Éléments de ligne ajustés/rejetés à l\'étape ' . $currentStatus;
            } else {
                Notification::make()->title('Action inconnue : ' . $this->selectedAction)->danger()->send();
                return;
            }
        } else {
            // Handle regular flow transitions
            switch ($this->selectedAction) {
                case 'request_info':
                    $newStatus = $currentStatus; // Maintain the stage
                    $subStatus = 'request_info';
                    $actionRemarks = 'Informations supplémentaires demandées à l\'étape ' . $currentStatus;
                    $this->additionalInfoRequested = true;
                    break;
                case 'reject':
                    $newStatus = $currentStatus; // Maintain the stage
                    $subStatus = 'reject';
                    $actionRemarks = 'Demande rejetée à l\'étape ' . $currentStatus;
                    $this->additionalInfoRequested = false;
                    break;
                case 'process':
                    $newStatus = is_array($step['next_status']) ? $step['next_status'][0] : $step['next_status'];
                    if (is_null($newStatus)) {
                        // Final stage - mark as completed
                        $newStatus = $currentStatus;
                        $subStatus = 'completed';
                        $actionRemarks = 'Processus terminé à l\'étape ' . $currentStatus;
                    } else {
                        $subStatus = 'in_progress';
                        $actionRemarks = 'Demande déplacée vers ' . $newStatus;
                    }
                    break;
                default:
                    Notification::make()->title('Action non valide')->danger()->send();
                    return;
            }
        }
        
        // Handle special case for Title Generation stage - mark as approved when issuing certificate
        if ($currentStatus === 'Title Generation' && $this->selectedAction === 'process') {
            $this->request->update(['current_status' => 'Approved']);
            $subStatus = 'completed';
            $newStatus = 'Approved';
            $actionRemarks = 'Certificat émis et demande approuvée';
        }

        // Handle Coordinator Final Validation - add signature to associated scheduling sheets
        if ($currentStatus === 'Coordinator Final Validation' && in_array($this->selectedAction, ['approve', 'validate', 'process'])) {
            try {
                // Find scheduling sheets that contain this request
                $schedulingSheets = SchedulingSheet::whereHas('requests', function ($query) {
                    $query->where('request_id', $this->request->id);
                })->get();
                
                if ($schedulingSheets->isNotEmpty()) {
                    $signatureService = new SignatureService();
                    
                    foreach ($schedulingSheets as $schedulingSheet) {
                        // Generate coordinator final validation signature
                        $signature = $signatureService->generateFinalValidationSignature(
                            $user,
                            $this->request->id,
                            $previousStatus,
                            $newStatus
                        );
                        
                        // Update scheduling sheet with validation signature
                        $schedulingSheet->update([
                            'validated_by_user_id' => $user->id,
                            'validated_by_signature' => $signature,
                            'validated_by_signature_date' => now(),
                        ]);
                        
                        \Log::info('Coordinator final validation signature added', [
                            'scheduling_sheet_id' => $schedulingSheet->id,
                            'fo_number' => $schedulingSheet->fo_number,
                            'validator_user_id' => $user->id,
                            'request_id' => $this->request->id
                        ]);
                    }
                }
            } catch (\Exception $e) {
                \Log::error('Failed to add coordinator validation signature: ' . $e->getMessage(), [
                    'request_id' => $this->request->id,
                    'user_id' => $user->id,
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        // Note: Automatic scheduling sheet generation removed - no longer auto-uploading documents when moving to FO Preparation

        // Batch database operations within a transaction for better performance
        \DB::transaction(function () use ($newStatus, $subStatus, $user, $comment, $actionRemarks, $previousStatus) {
            // Update request status
            $this->request->update(['current_status' => $newStatus, 'sub_status' => $subStatus]);
            
            // Create tracking record
            RequestTrack::create([
                'request_id' => $this->request->id,
                'user_id' => $user->id,
                'role' => $user->getRoleNames()->first(),
                'status' => $newStatus,
                'sub_status' => $this->selectedAction, // Track the action taken
                'remarks' => $actionRemarks,
                'comment' => $comment,
                'action_at' => now(),
            ]);
            
            // Create database notification
            if ($this->request->user) {
                DatabaseNotification::create([
                    'id' => \Illuminate\Support\Str::uuid(),
                    'user_id' => $this->request->user->id,
                    'from_user_id' => $user->id,
                    'push_type' => 1,
                    'title' => 'Statut de la demande mis à jou',
                    'message' => "Votre demande a été déplacée de '{$previousStatus}' to '{$newStatus}'",
                    'read' => false,
                    'object_id' => $this->request->id,
                    'object_type' => 'request',
                    'extra' => json_encode([
                        'previous_status' => $previousStatus,
                        'new_status' => $newStatus,
                        'comment' => $comment,
                        'request_title' => $this->request->title ?? 'Request #' . $this->request->id
                    ])
                ]);
            }
        });
        
        // Generate certificate if moving to Title Generation stage
        if ($newStatus === 'Title Generation' && $previousStatus !== 'Title Generation') {
            $this->generateTaxExemptionCertificate();
        }
        
        // Generate calculation notes PDF if moving from Financial Review to Calculation Notes Transmission
        if ($previousStatus === 'Financial Review' && $newStatus === 'Calculation Notes Transmission') {
            $this->generateCalculationNotesPDF();
        }

        // Send comprehensive email notifications based on workflow stage (async operation)
        try {
            $this->sendWorkflowNotifications($previousStatus, $newStatus, $this->selectedAction, $comment);
        } catch (\Exception $e) {
            \Log::error('Failed to send workflow notification emails: ' . $e->getMessage());
        }

        // Efficiently update cached properties instead of doing a fresh() query
        $this->cachedLatestTrack = (object) [
            'sub_status' => $this->selectedAction,
            'status' => $newStatus,
            'created_at' => now(),
        ];
        $this->cachedSubStatus = $this->selectedAction;
        $this->request->current_status = $newStatus;
        $this->request->sub_status = $subStatus;

        // Clear comment after processing
        $this->comment = '';
        
        // Reset selected action to appropriate default based on new status
        $newFlow = config('request-flow.flow');
        $newStep = $newFlow[$newStatus] ?? null;
        $newDecisionPoints = config('request-flow.decision_points');
        
        if ($newStep && isset($newStep['decision_based']) && $newStep['decision_based']) {
            // For decision-based stages, use first available decision point
            if (isset($newDecisionPoints[$newStatus])) {
                $this->selectedAction = array_keys($newDecisionPoints[$newStatus])[0];
            } else {
                $this->selectedAction = 'approve';
            }
        } else {
            // For non-decision-based stages, use 'process'
            $this->selectedAction = 'process';
        }

        Notification::make()
            ->title('Action traitée avec succès !')
            ->success()
            ->send();
    }

    /**
     * Send workflow-based email notifications
     */
    private function sendWorkflowNotifications(string $previousStatus, string $newStatus, string $action, string $comment = null): void
    {
        \Log::info('sendWorkflowNotifications called', [
            'previousStatus' => $previousStatus,
            'newStatus' => $newStatus,
            'action' => $action,
            'request_id' => $this->request->id,
            'user_id' => auth()->id()
        ]);
        
        // Refresh request to ensure we have latest data
        $this->request = $this->request->fresh(['user', 'project', 'schedulingSheets']);
        
        // Get scheduling sheet if available for FO-related notifications
        $schedulingSheet = $this->request->schedulingSheets()->latest()->first();
        
        // Handle initial application submission (only when actually moving FROM Application Submission TO Secretariat Review)
        if ($previousStatus === 'Application Submission' && $newStatus === 'Secretariat Review') {
            \Log::info('Triggering onApplicationSubmitted email', ['request_id' => $this->request->id]);
            EmailNotificationService::onApplicationSubmitted($this->request);
        }
        
        // Handle Secretariat Review actions
        if ($previousStatus === 'Secretariat Review') {
            \Log::info('Processing Secretariat Review action', [
                'action' => $action,
                'request_id' => $this->request->id
            ]);
            
            switch ($action) {
                case 'approve':
                case 'validate':
                    \Log::info('Sending Secretariat approve email', ['request_id' => $this->request->id]);
                    EmailNotificationService::onSecretariatReview($this->request, 'approve', $comment);
                    break;
                case 'reject':
                    \Log::info('Sending Secretariat reject email', ['request_id' => $this->request->id]);
                    EmailNotificationService::onSecretariatReview($this->request, 'reject', $comment);
                    break;
                case 'request_info':
                    \Log::info('Sending Secretariat request_info email', ['request_id' => $this->request->id]);
                    EmailNotificationService::onSecretariatReview($this->request, 'request_info', $comment);
                    break;
            }
        }
        
        // Handle Coordinator Review actions
        if ($previousStatus === 'Coordinator Review') {
            switch ($action) {
                case 'approve':
                case 'validate':
                    EmailNotificationService::onCoordinatorReview($this->request, 'validate', $comment);

                    // Notify validators (autorités fiscales) in Filament when the request enters Financial Review
                    try {
                        $validators = \App\Models\User::role(['Financial Authorities', 'DGI', 'DGDA', 'DGRAD'])->get();
                        if ($validators->isNotEmpty()) {
                            \App\Services\NotificationService::sendRequestNotification(
                                'validator_review_required',
                                'Nouveau dossier à valider',
                                "Un nouveau dossier d'exonération fiscale nécessite votre validation. Veuillez examiner les éléments qui vous concernent.",
                                $this->request,
                                auth()->user(),
                                $validators->all()
                            );
                        }
                    } catch (\Exception $e) {
                        \Log::error('Failed to notify validators for Financial Review stage', [
                            'request_id' => $this->request->id,
                            'error' => $e->getMessage()
                        ]);
                    }
                    break;
                case 'reject':
                    EmailNotificationService::onCoordinatorReview($this->request, 'reject', $comment);
                    break;
                case 'request_info':
                    EmailNotificationService::onCoordinatorReview($this->request, 'request_info', $comment);
                    break;
            }
        }
        
        // Handle Financial Review completion (when moving to Calculation Notes Transmission)
        if ($previousStatus === 'Financial Review' && $newStatus === 'Calculation Notes Transmission') {
            EmailNotificationService::onAllTaxAuthoritiesFinish($this->request);
        }
        
        // Handle Calculation Notes Transmission completion (when moving to FO Preparation)
        if ($previousStatus === 'Calculation Notes Transmission' && $newStatus === 'FO Preparation') {
            // Calculation notes have been transmitted, ready for FO preparation
            // You can add specific notification logic here if needed
        }
        
        // Handle FO Creation
        if ($newStatus === 'FO Preparation' || $newStatus === 'Transmission to Secretariat') {
            EmailNotificationService::onFoCreated($this->request, $schedulingSheet);
        }
        
        // Handle Explanatory Note Ready
        if ($newStatus === 'Coordinator Final Validation') {
            EmailNotificationService::onExplanatoryNoteReady($this->request, $schedulingSheet);
        }
        
        // Handle Coordinator sends to Minister
        if ($previousStatus === 'Coordinator Final Validation' && $newStatus === 'Ministerial Review') {
            EmailNotificationService::onCoordinatorSendsToMinister($this->request, $schedulingSheet);
        }
        
        // Handle Final Documents Ready
        if ($newStatus === 'Title Generation' || $newStatus === 'Approved') {
            EmailNotificationService::onFinalDocumentsReady($this->request);
        }

        // Generic notifications for stage/sub-status changes (email + Filament)
        $stageRolesMap = [
            'Secretariat Review' => ['Secretariat'],
            'Coordinator Review' => ['Coordinator'],
            'Financial Review' => ['Financial Authorities', 'DGI', 'DGDA', 'DGRAD'],
            'Calculation Notes Transmission' => ['Secretariat'],
            'FO Preparation' => ['DTMF Delegation', 'DTMF Assistant', 'DTMF Officers'],
            'Transmission to Secretariat' => ['Secretariat'],
            'Coordinator Final Validation' => ['Coordinator'],
            'Ministerial Review' => ['Chief of Staff', 'Fiscal Advisor', 'Minister of Finance'],
            'Title Generation' => ['DTMF Director', 'Secretariat'],
        ];
        $adminRoles = ['Admin', 'Super Admin'];

        $roles = $stageRolesMap[$newStatus] ?? [];
        $recipientUsers = collect();
        foreach (array_merge($roles, $adminRoles) as $roleName) {
            try {
                $recipientUsers = $recipientUsers->merge(\App\Models\User::role($roleName)->get());
            } catch (\Exception $e) {
                // ignore unknown roles
            }
        }
        $recipientUsers = $recipientUsers->unique('id');

        // French subject/body
        $subject = "Mise à jour de l'étape : {$newStatus}";
        $body = "Le dossier {$this->request->request_unique_number} est maintenant à l'étape « {$newStatus} ».";
        if (in_array($this->selectedAction, ['reject', 'request_info'])) {
            $actionLabel = $this->selectedAction === 'reject' ? 'rejeté' : 'information complémentaire demandée';
            $body .= " Action : {$actionLabel}.";
        }

        // NOTE: EmailNotificationService::broadcast removed to avoid duplicate emails
        // Only keeping the consolidated StageChangeNotification for applicants
        // Stakeholders will still get database notifications via NotificationService
        
        // Send consolidated email to applicant using StageChangeNotification for better formatting
        if ($this->request->user && $this->request->user->email) {
            try {
                Mail::to($this->request->user->email)
                    ->send(new StageChangeNotification(
                        $this->request,
                        $previousStatus,
                        $newStatus,
                        $comment
                    ));
            } catch (\Exception $e) {
                \Log::error('Failed to send consolidated stage change email to applicant: ' . $e->getMessage());
            }
        }
        
        // Database notifications (Filament) to stakeholders + admins
        if ($recipientUsers->isNotEmpty()) {
            \App\Services\NotificationService::sendRequestNotification(
                'stage_change',
                $subject,
                $body,
                $this->request,
                auth()->user(),
                $recipientUsers->all()
            );
        }
    }


    public function saveComment(): void
    {
        try {
            // Debug: Log the comment value
            \Log::info('Save Comment Called', ['comment' => $this->comment]);
            
            // Validate comment is not empty
            if (empty(trim($this->comment))) {
                Notification::make()
                    ->title('Le commentaire ne peut pas être vide')
                    ->danger()
                    ->send();
                return;
            }

            $user = auth()->user();
            $currentStatus = $this->request->current_status ?? 'Draft';
            $comment = trim($this->comment);
            
            // Debug: Log user and status
            \Log::info('User and Status', [
                'user_id' => $user->id,
                'role' => $user->getRoleNames()->first(),
                'current_status' => $currentStatus,
                'comment' => $comment
            ]);

            // Save comment to RequestTrack without changing status
            $track = RequestTrack::create([
                'request_id' => $this->request->id,
                'user_id' => $user->id,
                'role' => $user->getRoleNames()->first() ?? 'User',
                'status' => $currentStatus,
                'remarks' => 'Commentaire ajouté à l\'étape ' . $currentStatus,
                'comment' => $comment,
                'action_at' => now(),
            ]);
            
            \Log::info('Track created', ['track_id' => $track->id]);

            // Refresh request with updated tracks
            $this->request = $this->request->fresh(['tracks', 'project', 'user']);

            // Create database notification for comment
            try {
                if ($this->request->user && $this->request->user->id !== $user->id) {
                    DatabaseNotification::create([
                        'id' => \Illuminate\Support\Str::uuid(),
                        'user_id' => $this->request->user->id,
                        'from_user_id' => $user->id,
                        'push_type' => 1,
                        'title' => 'Nouveau commentaire sur votre demande',
                        'message' => "Un commentaire a été ajouté à votre demande à '{$currentStatus}' stage",
                        'read' => false,
                        'object_id' => $this->request->id,
                        'object_type' => 'request',
                        'extra' => json_encode([
                            'comment' => $comment,
                            'status' => $currentStatus,
                            'commenter_name' => $user->name ?? 'Staff Member',
                            'request_title' => $this->request->title ?? 'Request #' . $this->request->id
                        ])
                    ]);
                }
            } catch (\Exception $e) {
                // Log notification error but don't fail the comment save
                \Log::error('Failed to create comment notification: ' . $e->getMessage());
            }

            // Clear comment after saving
            $this->comment = '';

            Notification::make()
                ->title('Commentaire enregistré avec succès !')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Erreur lors de la sauvegarde du commentaire : ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title('Erreur lors de la sauvegarde du commentaire : ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    private function generateAndAttachSchedulingSheet(): void
    {
        try {
            $user = auth()->user();
            
            // Create new scheduling sheet
            $schedulingSheet = SchedulingSheet::create([
                'fo_number' => (new SchedulingSheet())->generateFONumber(),
                'prepared_by_user_id' => $user->id,
                'submission_date' => now(),
                'processing_status' => 'Ready for Authorization',
            ]);
            
            // Attach the current request to the scheduling sheet
            $schedulingSheet->requests()->attach($this->request->id);
            
            // Calculate totals based on request entities
            $schedulingSheet->calculateTotals();
            
            // Generate HTML content using the service
            $schedulingSheetService = new SchedulingSheetService();
            $htmlContent = $schedulingSheetService->generateHTML($schedulingSheet);
            
            // Update the scheduling sheet with HTML content
            $schedulingSheet->update([
                'html_content' => $htmlContent,
                'is_finalized' => true
            ]);
            
            // Create a document entry for the scheduling sheet
            \App\Models\Document::create([
                'request_id' => $this->request->id,
                'user_id' => $user->id,
                'title' => 'Scheduling Sheet (FO) - ' . $schedulingSheet->fo_number,
                'description' => 'Automatically generated scheduling sheet for FO preparation stage',
                'file_path' => 'scheduling-sheets/' . $schedulingSheet->fo_number . '.html',
                'note' => 'Generated during FO Preparation stage transition'
            ]);
            
            \Log::info('Scheduling sheet generated successfully', [
                'fo_number' => $schedulingSheet->fo_number,
                'request_id' => $this->request->id,
                'user_id' => $user->id
            ]);
            
            Notification::make()
                ->title('Feuille de planification générée avec succès !')
                ->body('FO Document ' . $schedulingSheet->fo_number . ' a été créé(e) et joint(e) à cette demande.')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Failed to generate scheduling sheet: ' . $e->getMessage(), [
                'request_id' => $this->request->id,
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title('Échec de la génération de la feuille de planification')
                ->body('Une erreur s`est produite lors de la génération du document FO : ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }

    // Entity management methods
    public function editEntity($entityId)
    {
        $entity = \App\Models\RequestEntity::find($entityId);
        if ($entity) {
            $this->editingEntityId = $entityId;
            $this->editingEntity = [
                'label' => $entity->label,
                'quantity' => $entity->quantity,
                'unit' => $entity->unit,
                'unit_price' => $entity->unit_price,
                'total' => $entity->total,
                'tax_rate' => $entity->tax_rate,
                'tax_amount' => $entity->tax_amount,
                'vat_included' => $entity->vat_included,
                'custom_duties' => $entity->custom_duties,
            ];
            $this->showEditModal = true;
        }
    }

    public function saveEntity()
    {
        $this->validate([
            'editingEntity.label' => 'required|string|max:255',
            'editingEntity.quantity' => 'required|numeric|min:0',
            'editingEntity.unit' => 'nullable|string|max:50',
            'editingEntity.unit_price' => 'required|numeric|min:0',
            'editingEntity.tax_rate' => 'required|numeric|min:0|max:100',
            'editingEntity.custom_duties' => ['required', 'string', 'max:255', Rule::in(\App\Models\RequestEntity::getCustomDutiesOptions())],
        ]);

        $entity = \App\Models\RequestEntity::find($this->editingEntityId);
        if ($entity) {
            // Calculate totals
            $total = $this->editingEntity['quantity'] * $this->editingEntity['unit_price'];
            $taxAmount = $total * ($this->editingEntity['tax_rate'] / 100);
            $vatIncluded = $total + $taxAmount;

            $entity->update([
                'label' => $this->editingEntity['label'],
                'quantity' => $this->editingEntity['quantity'],
                'unit' => $this->editingEntity['unit'],
                'unit_price' => $this->editingEntity['unit_price'],
                'total' => $total,
                'tax_rate' => $this->editingEntity['tax_rate'],
                'tax_amount' => $taxAmount,
                'vat_included' => $vatIncluded,
                'custom_duties' => $this->editingEntity['custom_duties'],
            ]);

            // Refresh the request to get updated entities
            $this->request = $this->request->fresh(['entities']);

            $this->closeEditModal();

            Notification::make()
                ->title('Entité mise à jour avec succès !!')
                ->success()
                ->send();
        }
    }

    public function disableEntity($entityId)
    {
        $entity = \App\Models\RequestEntity::find($entityId);
        if ($entity) {
            $workflowService = new RequestWorkflowService();
            $result = $workflowService->handleEntityStatusChange($entity, 'disabled');
            
            // Refresh the request to get updated entities and tracks
            $this->request = $this->request->fresh(['entities', 'tracks']);
            
            $notificationType = $result['auto_rejected'] ? 'warning' : 'warning';
            
            Notification::make()
                ->title($result['auto_rejected'] ? 'Entité désactivée et demande automatiquement rejetée !' : 'Entité désactivée avec succès !')
                ->body($result['auto_rejected'] ? $result['message'] : null)
                ->{$notificationType}()
                ->send();
        }
    }

    public function approveEntity($entityId)
    {
        $entity = \App\Models\RequestEntity::find($entityId);
        if ($entity) {
            $workflowService = new RequestWorkflowService();
            $result = $workflowService->handleEntityStatusChange($entity, 'approved');
            
            // Refresh the request to get updated entities
            $this->request = $this->request->fresh(['entities']);

            Notification::make()
                ->title('Entité approuvée avec succès ! !')
                ->success()
                ->send();
        }
    }

    public function enableEntity($entityId)
    {
        $entity = \App\Models\RequestEntity::find($entityId);
        if ($entity) {
            $workflowService = new RequestWorkflowService();
            $result = $workflowService->handleEntityStatusChange($entity, 'pending');
            
            // Refresh the request to get updated entities
            $this->request = $this->request->fresh(['entities']);

            Notification::make()
                ->title('Entité activée avec succès !')
                ->success()
                ->send();
        }
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->editingEntityId = null;
        $this->editingEntity = [];
    }

    // Computed property to get approved entities total
    public function getApprovedEntitiesTotal()
    {
        return $this->request->entities()->where('status', 'approved')->sum('vat_included');
    }

    // Computed property to get disabled entities total  
    public function getDisabledEntitiesTotal()
    {
        return $this->request->entities()->where('status', 'disabled')->sum('vat_included');
    }
    
    // Certificate management methods
    private function checkCertificateExists(): void
    {
        $filename = 'certificate_' . $this->request->id . '.pdf';
        if (Storage::disk('public')->exists('Downloads/' . $filename)) {
            $this->certificateFilename = $filename;
        }
    }
    
    private function generateTaxExemptionCertificate(): void
    {
        try {
            $certificateService = new CertificateService();
            
            // Load request with necessary relationships
            $requestWithRelations = Request::with(['project', 'user', 'entities'])->findOrFail($this->request->id);
            
            $filename = $certificateService->generateCertificate($requestWithRelations);
            $this->certificateFilename = $filename;
            
            \Log::info('Tax Exemption Certificate generated successfully', [
                'request_id' => $this->request->id,
                'filename' => $filename,
                'user_id' => auth()->id()
            ]);
            
            Notification::make()
                ->title('Certificat d`exonération fiscale généré avec succès !')
                ->body('Le certificat a été généré automatiquement et est maintenant disponible au téléchargement.')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Failed to generate Tax Exemption Certificate: ' . $e->getMessage(), [
                'request_id' => $this->request->id,
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title('Échec de la génération du certificat d`exonération fiscale')
                ->body('Une erreur s`est produite lors de la génération du certificat : ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    public function viewCertificate(): void
    {
        if ($this->certificateFilename && Storage::disk('public')->exists('Downloads/' . $this->certificateFilename)) {
            // Use Storage::disk to get the correct URL instead of asset() helper
            $url = Storage::disk('public')->url('Downloads/' . $this->certificateFilename);
            $this->dispatch('open-url', url: $url);
        } else {
            Notification::make()
                ->title('Certificat introuvable')
                ->body('Le fichier du certificat n`a pas pu être trouvé.')
                ->warning()
                ->send();
        }
    }
    
    public function downloadCertificate()
    {
        if ($this->certificateFilename && Storage::disk('public')->exists('Downloads/' . $this->certificateFilename)) {
            return Storage::disk('public')->download('Downloads/' . $this->certificateFilename, 'Tax_Exemption_Certificate_' . $this->request->id . '.pdf');
        } else {
            Notification::make()
                ->title('Certificat introuvable')
                ->body('Le fichier du certificat n`a pas pu être trouvé.')
                ->warning()
                ->send();
        }
    }

    /**
     * Check if current user has access to perform actions on the current request stage
     *
     * @return bool
     */
    public function canUserPerformActionsOnCurrentStage(): bool
    {
        $stageAccessService = new StageAccessControlService();
        $currentStage = $this->request->current_status ?? 'Secretariat Review';
        $subStage = null;
        
        // For Ministerial Review, check if there's a sub-stage
        if ($currentStage === 'Ministerial Review') {
            // You can determine the sub-stage from the request or other logic
            // For now, we'll leave it as null and the service will handle it
        }
        
        return $stageAccessService->canUserPerformActionsOnStage($currentStage, $subStage);
    }
    
    /**
     * Check if the comment section should be hidden for current user
     *
     * @return bool
     */
    public function shouldHideCommentSection(): bool
    {
        $currentStage = $this->request->current_status ?? 'Secretariat Review';
        
        // Hide the comment + actions block on Request Details during the FO flow.
        // Actions for these stages are handled from FO details, not request details.
        $hideDuringFoStages = [
            'FO Preparation',
            'Transmission to Secretariat',
            'Coordinator Final Validation',
            'Ministerial Review',
        ];
        if (in_array($currentStage, $hideDuringFoStages, true)) {
            return true;
        }
        
        // Otherwise, fall back to access-control based visibility
        $stageAccessService = new StageAccessControlService();
        $subStage = null;
        return $stageAccessService->shouldHideCommentSection($currentStage, $subStage);
    }
    
    /**
     * Get current user's role for display
     *
     * @return string|null
     */
    public function getCurrentUserRole(): ?string
    {
        $stageAccessService = new StageAccessControlService();
        return $stageAccessService->getCurrentUserRole();
    }
    
    /**
     * Get stage access information for debugging
     *
     * @return array
     */
    public function getStageAccessInfo(): array
    {
        $stageAccessService = new StageAccessControlService();
        $currentStage = $this->request->current_status ?? 'Secretariat Review';
        $subStage = null;
        
        return $stageAccessService->getStageAccessInfo($currentStage, $subStage);
    }
    
    /**
     * Generate calculation notes PDF automatically when transitioning from Financial Review to Calculation Notes Transmission
     * 
     * @return void
     */
    private function generateCalculationNotesPDF(): void
    {
        try {
            $calculationService = new CalculationNotesService();
            
            // Load request with necessary relationships
            $requestWithRelations = Request::with(['user', 'project', 'contract', 'entities', 'files'])->findOrFail($this->request->id);
            
            \Log::info('Starting calculation notes PDF generation', [
                'request_id' => $this->request->id,
                'user_id' => auth()->id(),
                'approved_entities_count' => $requestWithRelations->entities->where('status', 'approved')->count()
            ]);
            
            // Generate the PDF
            $filename = $calculationService->generateCalculationNotes($requestWithRelations);
            
            \Log::info('Calculation notes PDF generated successfully', [
                'request_id' => $this->request->id,
                'filename' => $filename,
                'user_id' => auth()->id()
            ]);
            
            // Create document record in database
            $document = $calculationService->createDocumentRecord($requestWithRelations, $filename);
            
            \Log::info('Document record created for calculation notes', [
                'request_id' => $this->request->id,
                'document_id' => $document->id,
                'filename' => $filename
            ]);
            
            // Check if S3 is configured and upload there as well
            if ($this->shouldUploadToS3()) {
                $this->uploadCalculationNotesToS3($filename);
            }
            
            // Update the calculation summary filename for display
            $this->calculationSummaryFilename = $filename;
            
            Notification::make()
                ->title('Note de calcul générée avec succès !')
                ->body('Le document de note de calcul a été généré automatiquement et est maintenant disponible.')
                ->success()
                ->send();
                
        } catch (\Exception $e) {
            \Log::error('Failed to generate calculation notes PDF: ' . $e->getMessage(), [
                'request_id' => $this->request->id,
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            Notification::make()
                ->title('Échec de la génération de la note de calcul')
                ->body('Une erreur s\'est produite lors de la génération du document : ' . $e->getMessage())
                ->danger()
                ->send();
        }
    }
    
    /**
     * Check if S3 storage should be used for calculation notes
     * 
     * @return bool
     */
    private function shouldUploadToS3(): bool
    {
        return !empty(config('filesystems.disks.s3.key')) && 
               !empty(config('filesystems.disks.s3.secret')) && 
               !empty(config('filesystems.disks.s3.bucket'));
    }
    
    /**
     * Upload calculation notes PDF to S3 storage
     * 
     * @param string $filename
     * @return void
     */
    private function uploadCalculationNotesToS3(string $filename): void
    {
        try {
            // Get the PDF content from local storage
            $pdfContent = Storage::disk('public')->get('calculation-notes/' . $filename);
            
            // Upload to S3
            Storage::disk('s3')->put('calculation-notes/' . $filename, $pdfContent);
            
            \Log::info('Calculation notes PDF uploaded to S3 successfully', [
                'request_id' => $this->request->id,
                'filename' => $filename,
                'bucket' => config('filesystems.disks.s3.bucket')
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Failed to upload calculation notes PDF to S3: ' . $e->getMessage(), [
                'request_id' => $this->request->id,
                'filename' => $filename,
                'error' => $e->getMessage()
            ]);
            
            // Don't fail the main process if S3 upload fails, just log it
        }
    }
    
    // Calculation Summary management methods
    private function checkCalculationSummaryExists(): void
    {
        // Check if calculation summary document exists in the documents table
        $calculationDocument = $this->request->documents()
            ->where('title', 'LIKE', 'Note de Calcul%')
            ->where('file_path', 'LIKE', 'calculation-notes/%')
            ->latest()
            ->first();
            
        if ($calculationDocument) {
            // Extract filename from file_path
            $this->calculationSummaryFilename = basename($calculationDocument->file_path);
        }
    }
    
    public function viewCalculationSummary(): void
    {
        if (!$this->calculationSummaryFilename) {
            Notification::make()
                ->title('Note de calcul introuvable')
                ->body('Le fichier de la note de calcul n\'a pas pu être trouvé.')
                ->warning()
                ->send();
            return;
        }
        
        // Try S3 first, then public storage
        $url = null;
        if ($this->shouldUploadToS3() && Storage::disk('s3')->exists('calculation-notes/' . $this->calculationSummaryFilename)) {
            $url = Storage::disk('s3')->url('calculation-notes/' . $this->calculationSummaryFilename);
        } elseif (Storage::disk('public')->exists('calculation-notes/' . $this->calculationSummaryFilename)) {
            $url = Storage::disk('public')->url('calculation-notes/' . $this->calculationSummaryFilename);
        }
        
        if ($url) {
            $this->dispatch('open-url', url: $url);
        } else {
            Notification::make()
                ->title('Note de calcul introuvable')
                ->body('Le fichier de la note de calcul n\'a pas pu être trouvé.')
                ->warning()
                ->send();
        }
    }
    
    public function downloadCalculationSummary()
    {
        if (!$this->calculationSummaryFilename) {
            Notification::make()
                ->title('Note de calcul introuvable')
                ->body('Le fichier de la note de calcul n\'a pas pu être trouvé.')
                ->warning()
                ->send();
            return;
        }
        
        // Try public storage first for downloads
        if (Storage::disk('public')->exists('calculation-notes/' . $this->calculationSummaryFilename)) {
            return Storage::disk('public')->download(
                'calculation-notes/' . $this->calculationSummaryFilename, 
                'Calculation_Summary_' . $this->request->request_unique_number . '.pdf'
            );
        } 
        // Try S3 if public storage doesn't have it
        elseif ($this->shouldUploadToS3() && Storage::disk('s3')->exists('calculation-notes/' . $this->calculationSummaryFilename)) {
            return Storage::disk('s3')->download(
                'calculation-notes/' . $this->calculationSummaryFilename, 
                'Calculation_Summary_' . $this->request->request_unique_number . '.pdf'
            );
        }
        else {
            Notification::make()
                ->title('Note de calcul introuvable')
                ->body('Le fichier de la note de calcul n\'a pas pu être trouvé.')
                ->warning()
                ->send();
        }
    }

}
