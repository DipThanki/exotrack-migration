<?php

namespace App\Services;

use App\Models\Request;
use App\Models\RequestEntity;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class ExternalAuthorityService
{
    /**
     * Submit request entities to external authority systems
     */
    public function submitToAuthorities(Request $request): array
    {
        $results = [];
        $authorities = Config::get('authorities.authorities');
        
        if (!Config::get('authorities.integration.enabled', false)) {
            Log::info('External authority integration is disabled, using internal workflow');
            return $this->handleInternalWorkflow($request);
        }

        foreach ($authorities as $authorityCode => $config) {
            $entities = $this->getEntitiesForAuthority($request, $authorityCode);
            
            if ($entities->isEmpty()) {
                continue;
            }

            try {
                $response = $this->submitToAuthority($request, $entities, $authorityCode, $config);
                $results[$authorityCode] = [
                    'status' => 'success',
                    'response' => $response,
                    'entities_count' => $entities->count()
                ];
                
                // Update entity statuses
                $this->updateEntityStatuses($entities, 'submitted_external');
                
            } catch (\Exception $e) {
                Log::error("Failed to submit to {$authorityCode}: " . $e->getMessage());
                
                $results[$authorityCode] = [
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'entities_count' => $entities->count()
                ];
                
                // Fallback to internal workflow if configured
                if (Config::get('authorities.integration.fallback_to_internal', true)) {
                    $results[$authorityCode]['fallback'] = 'internal_workflow';
                    $this->updateEntityStatuses($entities, 'pending_internal');
                }
            }
        }

        return $results;
    }

    /**
     * Get entities that belong to a specific authority
     */
    protected function getEntitiesForAuthority(Request $request, string $authorityCode)
    {
        $customDuties = RequestEntity::getCustomDutiesForRole($authorityCode);
        
        return $request->entities->filter(function ($entity) use ($customDuties) {
            return in_array($entity->custom_duties, $customDuties);
        });
    }

    /**
     * Submit entities to a specific authority
     */
    protected function submitToAuthority(Request $request, $entities, string $authorityCode, array $config)
    {
        $url = $config['api_base_url'] . $config['endpoints']['submit_request'];
        
        $payload = [
            'request_id' => $request->id,
            'request_number' => $request->request_unique_number,
            'project_name' => $request->project->name ?? '',
            'applicant_name' => $request->user->name ?? '',
            'entities' => $entities->map(function ($entity) {
                return [
                    'id' => $entity->id,
                    'label' => $entity->label,
                    'quantity' => $entity->quantity,
                    'unit_price' => $entity->unit_price,
                    'total' => $entity->total,
                    'custom_duties' => $entity->custom_duties,
                ];
            }),
            'callback_url' => route('api.authority.webhook', ['authority' => strtolower($authorityCode)]),
        ];

        $response = Http::timeout($config['timeout'])
            ->withHeaders([
                'Authorization' => 'Bearer ' . $config['api_key'],
                'Content-Type' => 'application/json',
            ])
            ->post($url, $payload);

        if (!$response->successful()) {
            throw new \Exception("HTTP {$response->status()}: {$response->body()}");
        }

        return $response->json();
    }

    /**
     * Check status of a request at external authority
     */
    public function checkAuthorityStatus(Request $request, string $authorityCode): ?array
    {
        $config = Config::get("authorities.authorities.{$authorityCode}");
        
        if (!$config || !Config::get('authorities.integration.enabled', false)) {
            return null;
        }

        try {
            $url = $config['api_base_url'] . str_replace('{request_id}', $request->id, $config['endpoints']['check_status']);
            
            $response = Http::timeout($config['timeout'])
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $config['api_key'],
                ])
                ->get($url);

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Exception $e) {
            Log::error("Failed to check status at {$authorityCode}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Handle webhook responses from external authorities
     */
    public function handleWebhookResponse(string $authorityCode, array $data): bool
    {
        try {
            $requestId = $data['request_id'] ?? null;
            $status = $data['status'] ?? null;
            $entityApprovals = $data['entity_approvals'] ?? [];

            if (!$requestId || !$status) {
                throw new \Exception('Invalid webhook data: missing request_id or status');
            }

            $request = Request::find($requestId);
            if (!$request) {
                throw new \Exception("Request {$requestId} not found");
            }

            // Update entity statuses based on authority response
            foreach ($entityApprovals as $entityId => $approval) {
                $entity = RequestEntity::find($entityId);
                if ($entity) {
                    $entity->update([
                        'status' => $approval['approved'] ? 'approved' : 'disabled',
                        // You might want to add more fields to track external approval details
                    ]);
                }
            }

            // Check if all authorities have completed their review
            $financialService = new FinancialAuthorityService();
            if ($financialService->allAuthoritiesCompleted($request)) {
                // Move request to next stage
                $workflowService = new RequestWorkflowService();
                $workflowService->moveToNextStage($request, 'Financial Review', 'validate');
            }

            Log::info("Webhook processed successfully for {$authorityCode}", [
                'request_id' => $requestId,
                'status' => $status
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error("Failed to process webhook for {$authorityCode}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Handle internal workflow when external integration is not available
     */
    protected function handleInternalWorkflow(Request $request): array
    {
        // This maintains the existing internal workflow
        return [
            'internal_workflow' => [
                'status' => 'active',
                'message' => 'Using internal authority workflow'
            ]
        ];
    }

    /**
     * Update entity statuses in batch
     */
    protected function updateEntityStatuses($entities, string $status): void
    {
        foreach ($entities as $entity) {
            $entity->update(['status' => $status]);
        }
    }
}
