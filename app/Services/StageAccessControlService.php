<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

class StageAccessControlService
{
    /**
     * Stage to role mapping based on the business requirements
     */
    private const STAGE_ROLE_MAPPING = [
        'Secretariat Review' => ['Secretariat'],
        'Coordinator Review' => ['Coordinator'],
        'Financial Review' => ['Financial Authorities', 'DTMF Assistant', 'DTMF Officers', 'DTMF Delegate'],
        'Calculation Notes Transmission' => ['Secretariat'],
        'FO Preparation' => ['Financial Authorities', 'DTMF Assistant', 'DTMF Officers', 'DTMF Delegate', 'Fiscal Advisor', 'Chief of Staff'],
        'Transmission to Secretariat' => ['Secretariat'],
        'Coordinator Final Validation' => ['Coordinator'],
        'Ministerial Review' => [
            // Main stage access
            'Fiscal Advisor', 'Chief of Staff', 'Chief of Staff ', 'Minister of Finance'
        ],
    ];

    /**
     * Ministerial sub-stage to role mapping
     */
    private const MINISTERIAL_SUB_STAGE_MAPPING = [
        'Fiscal Advisor Review' => ['Fiscal Advisor'],
        'Chief of Staff Review' => ['Chief of Staff', 'Chief of Staff '],
        'Minister of Finance Review' => ['Minister of Finance'],
    ];

    /**
     * Check if the current user has access to perform actions on the given request stage
     *
     * @param string $currentStage
     * @param string|null $subStage For ministerial review sub-stages
     * @return bool
     */
    public function canUserPerformActionsOnStage(string $currentStage, ?string $subStage = null): bool
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        // Super Admin has access to all stages
        if ($user->hasRole('Super Admin')) {
            return true;
        }

        // For Ministerial Review, check sub-stage permissions
        if ($currentStage === 'Ministerial Review' && $subStage) {
            return $this->canUserAccessMinisterialSubStage($subStage);
        }

        // Check if the user has access to the current stage
        $allowedRoles = self::STAGE_ROLE_MAPPING[$currentStage] ?? [];
        
        foreach ($allowedRoles as $roleName) {
            if ($user->hasRole($roleName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has access to a specific ministerial sub-stage
     *
     * @param string $subStage
     * @return bool
     */
    private function canUserAccessMinisterialSubStage(string $subStage): bool
    {
        $user = Auth::user();
        
        if (!$user) {
            return false;
        }

        $allowedRoles = self::MINISTERIAL_SUB_STAGE_MAPPING[$subStage] ?? [];
        
        foreach ($allowedRoles as $roleName) {
            if ($user->hasRole($roleName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get all stages that a user has access to
     *
     * @return array
     */
    public function getUserAccessibleStages(): array
    {
        $user = Auth::user();
        
        if (!$user) {
            return [];
        }

        // Super Admin has access to all stages
        if ($user->hasRole('Super Admin')) {
            return array_keys(self::STAGE_ROLE_MAPPING);
        }

        $accessibleStages = [];
        
        foreach (self::STAGE_ROLE_MAPPING as $stage => $allowedRoles) {
            foreach ($allowedRoles as $roleName) {
                if ($user->hasRole($roleName)) {
                    $accessibleStages[] = $stage;
                    break;
                }
            }
        }

        return $accessibleStages;
    }

    /**
     * Check if user can add comments to a request
     *
     * @param string $currentStage
     * @param string|null $subStage
     * @return bool
     */
    public function canUserAddComment(string $currentStage, ?string $subStage = null): bool
    {
        return $this->canUserPerformActionsOnStage($currentStage, $subStage);
    }

    /**
     * Check if user can perform specific action on a request
     *
     * @param string $currentStage
     * @param string $action
     * @param string|null $subStage
     * @return bool
     */
    public function canUserPerformAction(string $currentStage, string $action, ?string $subStage = null): bool
    {
        // First check if user has access to the stage
        if (!$this->canUserPerformActionsOnStage($currentStage, $subStage)) {
            return false;
        }

        // Additional action-specific checks can be added here if needed
        // For now, if user has access to the stage, they can perform all actions on that stage
        
        return true;
    }

    /**
     * Get user's current role for display purposes
     *
     * @return string|null
     */
    public function getCurrentUserRole(): ?string
    {
        $user = Auth::user();
        
        if (!$user) {
            return null;
        }

        return $user->getRoleNames()->first();
    }

    /**
     * Check if the comment section should be hidden for a specific stage
     *
     * @param string $currentStage
     * @param string|null $subStage
     * @return bool
     */
    public function shouldHideCommentSection(string $currentStage, ?string $subStage = null): bool
    {
        // If user doesn't have access to the stage, hide the comment section
        return !$this->canUserPerformActionsOnStage($currentStage, $subStage);
    }

    /**
     * Get stage access information for debugging/logging
     *
     * @param string $currentStage
     * @param string|null $subStage
     * @return array
     */
    public function getStageAccessInfo(string $currentStage, ?string $subStage = null): array
    {
        $user = Auth::user();
        
        return [
            'user_id' => $user?->id,
            'user_role' => $this->getCurrentUserRole(),
            'current_stage' => $currentStage,
            'sub_stage' => $subStage,
            'has_access' => $this->canUserPerformActionsOnStage($currentStage, $subStage),
            'allowed_roles' => self::STAGE_ROLE_MAPPING[$currentStage] ?? [],
            'is_super_admin' => $user?->hasRole('Super Admin') ?? false,
        ];
    }
}
