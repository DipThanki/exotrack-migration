<?php

namespace App\Services;

use App\Models\RequestEntity;
use App\Models\Request;
use Illuminate\Support\Collection;

class FinancialAuthorityService
{
    /**
     * Get entities that a specific role can review and approve
     * 
     * @param Request $request
     * @param string $role
     * @return Collection
     */
    public function getEntitiesForRole(Request $request, string $role): Collection
    {
        $responsibleDuties = RequestEntity::getCustomDutiesForRole($role);
        
        if (empty($responsibleDuties)) {
            return collect(); // Return empty collection if role has no duties
        }
        
        return $request->entities->filter(function ($entity) use ($responsibleDuties) {
            return in_array($entity->custom_duties, $responsibleDuties);
        });
    }
    
    /**
     * Get completion status for all financial authorities for a request
     * 
     * @param Request $request
     * @return array
     */
    public function getCompletionStatus(Request $request): array
    {
        $authorities = ['DGI', 'DGDA', 'DGRAD'];
        $status = [];
        
        foreach ($authorities as $authority) {
            $entities = $this->getEntitiesForRole($request, $authority);
            
            $total = $entities->count();
            $pending = $entities->where('status', 'pending')->count();
            $approved = $entities->where('status', 'approved')->count();
            $disabled = $entities->where('status', 'disabled')->count();
            
            $isCompleted = $pending === 0 && $total > 0;
            
            $status[$authority] = [
                'authority' => $authority,
                'total_entities' => $total,
                'pending' => $pending,
                'approved' => $approved,
                'disabled' => $disabled,
                'is_completed' => $isCompleted,
                'has_entities' => $total > 0
            ];
        }
        
        return $status;
    }
    
    /**
     * Check if all authorities have completed their review
     * 
     * @param Request $request
     * @return bool
     */
    public function allAuthoritiesCompleted(Request $request): bool
    {
        $completionStatus = $this->getCompletionStatus($request);
        
        foreach ($completionStatus as $status) {
            if ($status['has_entities'] && !$status['is_completed']) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Get a human-readable description of the mapping
     * 
     * @return array
     */
    public function getMappingDescription(): array
    {
        return [
            'DGI' => [
                'name' => 'Direction Générale des Impôts',
                'description' => 'Tax Authority responsible for VAT',
                'custom_duties' => ['TVA', 'TVA à l\'importation']
            ],
            'DGDA' => [
                'name' => 'Direction Générale des Douanes Algériennes', 
                'description' => 'Customs Authority responsible for customs duties',
                'custom_duties' => ['Droits de douanes']
            ],
            'DGRAD' => [
                'name' => 'Direction Générale de la Réglementation et des Affaires Douanières',
                'description' => 'Administrative Revenue Authority responsible for DGRAD taxes',
                'custom_duties' => ['Taxes DGRAD à l\'importation']
            ]
        ];
    }
}
