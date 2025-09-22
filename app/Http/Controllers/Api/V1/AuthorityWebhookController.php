<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\ResponseController;
use App\Services\ExternalAuthorityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;

class AuthorityWebhookController extends ResponseController
{
    protected $externalAuthorityService;

    public function __construct(ExternalAuthorityService $externalAuthorityService)
    {
        $this->externalAuthorityService = $externalAuthorityService;
    }

    /**
     * Handle webhook from DGI authority
     */
    public function dgiWebhook(Request $request)
    {
        return $this->handleWebhook('DGI', $request);
    }

    /**
     * Handle webhook from DGDA authority
     */
    public function dgdaWebhook(Request $request)
    {
        return $this->handleWebhook('DGDA', $request);
    }

    /**
     * Handle webhook from DGRAD authority
     */
    public function dgradWebhook(Request $request)
    {
        return $this->handleWebhook('DGRAD', $request);
    }

    /**
     * Generic webhook handler
     */
    public function handleWebhook(string $authority, Request $request)
    {
        try {
            // Verify webhook signature if configured
            if (!$this->verifyWebhookSignature($request)) {
                Log::warning("Invalid webhook signature from {$authority}");
                return $this->sendError('Invalid signature', [], 401);
            }

            $data = $request->all();
            
            Log::info("Received webhook from {$authority}", [
                'authority' => $authority,
                'data' => $data
            ]);

            $success = $this->externalAuthorityService->handleWebhookResponse($authority, $data);

            if ($success) {
                return $this->sendResponse([], "Webhook processed successfully for {$authority}");
            } else {
                return $this->sendError("Failed to process webhook for {$authority}", [], 500);
            }

        } catch (\Exception $e) {
            Log::error("Webhook error for {$authority}: " . $e->getMessage());
            return $this->sendError('Internal server error', [], 500);
        }
    }

    /**
     * Verify webhook signature for security
     */
    private function verifyWebhookSignature(Request $request): bool
    {
        $webhookSecret = Config::get('authorities.webhook.secret');
        
        if (!$webhookSecret) {
            return true; // No signature verification configured
        }

        $signature = $request->header('X-Signature');
        if (!$signature) {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $request->getContent(), $webhookSecret);
        
        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Get webhook status and configuration info
     */
    public function webhookInfo()
    {
        $info = [
            'integration_enabled' => Config::get('authorities.integration.enabled', false),
            'authorities' => [],
        ];

        foreach (Config::get('authorities.authorities', []) as $code => $config) {
            $info['authorities'][$code] = [
                'name' => $config['name'],
                'webhook_url' => route('api.authority.webhook', ['authority' => strtolower($code)]),
                'enabled' => !empty($config['api_base_url']),
            ];
        }

        return $this->sendResponse($info, 'Webhook configuration retrieved successfully');
    }
}
