<?php

namespace App\Services;

use App\Models\Request;
use App\Models\RequestEntity;
use App\Models\RequestTrack;
use App\Models\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\StageChangeNotification;

class RequestWorkflowService
{
    /**
     * Handle entity status change and check for auto-rejection
     * 
     * @param RequestEntity $entity
     * @param string $newStatus
     * @return array ['auto_rejected' => bool, 'message' => string]
     */
    public function handleEntityStatusChange(RequestEntity $entity, string $newStatus): array
    {
        $request = $entity->request;
        $oldStatus = $entity->status;
        
        // Update the entity status
        $entity->update(['status' => $newStatus]);
        
        // Log the entity status change
        Log::info('Entity status changed', [
            'entity_id' => $entity->id,
            'request_id' => $request->id,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'user_id' => auth()->id()
        ]);
        
        // Check if this change triggers auto-rejection
        if ($newStatus === 'disabled') {
            return $this->checkAndHandleAutoRejection($request);
        }
        
        return [
            'auto_rejected' => false,
            'message' => ucfirst($newStatus === 'approved' ? 'approved' : ($newStatus === 'disabled' ? 'disabled' : 'enabled')) . ' successfully!'
        ];
    }
    
    /**
     * Check if all entities are disabled and auto-reject if so
     * 
     * @param Request $request
     * @return array ['auto_rejected' => bool, 'message' => string]
     */
    public function checkAndHandleAutoRejection(Request $request): array
    {
        if ($request->hasAllEntitiesDisabled()) {
            $wasAutoRejected = $request->autoRejectIfAllEntitiesDisabled();
            
            if ($wasAutoRejected) {
                return [
                    'auto_rejected' => true,
                    'message' => 'Entity disabled and request auto-rejected! Since all entities in this request are now disabled, the request has been automatically rejected at the current stage.'
                ];
            }
        }
        
        return [
            'auto_rejected' => false,
            'message' => 'Entity disabled successfully!'
        ];
    }
    
    /**
     * Get summary of entity statuses for a request
     * 
     * @param Request $request
     * @return array
     */
    public function getEntityStatusSummary(Request $request): array
    {
        $entities = $request->entities();
        $total = $entities->count();
        
        if ($total === 0) {
            return [
                'total' => 0,
                'disabled' => 0,
                'approved' => 0,
                'pending' => 0,
                'rejected' => 0,
                'all_disabled' => false,
                'has_approved' => false
            ];
        }
        
        $statusCounts = $entities->select('status')
            ->get()
            ->groupBy('status')
            ->map(function ($group) {
                return $group->count();
            })
            ->toArray();
        
        return [
            'total' => $total,
            'disabled' => $statusCounts['disabled'] ?? 0,
            'approved' => $statusCounts['approved'] ?? 0,
            'pending' => $statusCounts['pending'] ?? 0,
            'rejected' => $statusCounts['rejected'] ?? 0,
            'all_disabled' => ($statusCounts['disabled'] ?? 0) === $total,
            'has_approved' => ($statusCounts['approved'] ?? 0) > 0
        ];
    }
    
    /**
     * Check if request can proceed to next stage based on entity statuses
     * 
     * @param Request $request
     * @return array ['can_proceed' => bool, 'reason' => string]
     */
    public function canRequestProceed(Request $request): array
    {
        $summary = $this->getEntityStatusSummary($request);
        
        if ($summary['total'] === 0) {
            return [
                'can_proceed' => false,
                'reason' => 'No entities found in this request'
            ];
        }
        
        if ($summary['all_disabled']) {
            return [
                'can_proceed' => false,
                'reason' => 'All entities in this request have been disabled'
            ];
        }
        
        // For Financial Review stage, at least some entities should be approved
        if ($request->current_status === 'Financial Review' && !$summary['has_approved']) {
            return [
                'can_proceed' => false,
                'reason' => 'At least one entity must be approved before proceeding from Financial Review stage'
            ];
        }
        
        return [
            'can_proceed' => true,
            'reason' => 'Request can proceed to next stage'
        ];
    }
    
    /**
     * Get entities that the current user's role is responsible for
     * 
     * @param Request $request
     * @param string|null $userRole
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEntitiesForUserRole(Request $request, ?string $userRole = null): \Illuminate\Database\Eloquent\Collection
    {
        if (!$userRole) {
            $user = auth()->user();
            $userRole = $user?->getRoleNames()->first();
        }
        
        if (!$userRole) {
            return $request->entities;
        }
        
        // Get custom duties that this role is responsible for
        $responsibleDuties = RequestEntity::getCustomDutiesForRole($userRole);
        
        if (empty($responsibleDuties)) {
            // If role has no specific duties, return all entities (e.g., Super Admin)
            return $request->entities;
        }
        
        // Filter entities based on custom duties
        return $request->entities->filter(function ($entity) use ($responsibleDuties) {
            return in_array($entity->custom_duties, $responsibleDuties);
        });
    }
    
    /**
     * Check if all authorities have completed their review for Financial Review stage
     * 
     * @param Request $request
     * @return array ['all_completed' => bool, 'completion_summary' => array]
     */
    public function checkFinancialAuthoritiesCompletion(Request $request): array
    {
        $authorities = ['DGI', 'DGDA', 'DGRAD'];
        $completionSummary = [];
        $allCompleted = true;
        
        foreach ($authorities as $authority) {
            $authorityEntities = $request->entities->filter(function ($entity) use ($authority) {
                $responsibleDuties = RequestEntity::getCustomDutiesForRole($authority);
                return in_array($entity->custom_duties, $responsibleDuties);
            });
            
            $totalEntities = $authorityEntities->count();
            $approvedEntities = $authorityEntities->where('status', 'approved')->count();
            $disabledEntities = $authorityEntities->where('status', 'disabled')->count();
            $pendingEntities = $authorityEntities->where('status', 'pending')->count();
            
            $authorityCompleted = $pendingEntities === 0 && $totalEntities > 0; // No pending entities means authority is done
            
            $completionSummary[$authority] = [
                'total' => $totalEntities,
                'approved' => $approvedEntities,
                'disabled' => $disabledEntities,
                'pending' => $pendingEntities,
                'completed' => $authorityCompleted
            ];
            
            if (!$authorityCompleted && $totalEntities > 0) {
                $allCompleted = false;
            }
        }
        
        return [
            'all_completed' => $allCompleted,
            'completion_summary' => $completionSummary
        ];
    }
    
    /**
     * Validate request before stage transition
     * 
     * @param Request $request
     * @param string $targetStage
     * @return array ['valid' => bool, 'message' => string]
     */
    public function validateStageTransition(Request $request, string $targetStage): array
    {
        $proceedCheck = $this->canRequestProceed($request);
        
        if (!$proceedCheck['can_proceed']) {
            return [
                'valid' => false,
                'message' => 'Cannot proceed to ' . $targetStage . ': ' . $proceedCheck['reason']
            ];
        }
        
        return [
            'valid' => true,
            'message' => 'Stage transition is valid'
        ];
    }
}
