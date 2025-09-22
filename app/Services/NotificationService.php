<?php

namespace App\Services;

use App\Models\User;
use App\Models\Project;
use App\Models\Request;
use App\Models\Contract;
use App\Models\Notification as CustomNotification;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Send a project-related notification
     */
    public static function sendProjectNotification(
        string $type,
        string $title,
        string $message,
        Project $project,
        User $fromUser,
        array $recipients = []
    ): void {
        try {
            // If no recipients specified, notify all relevant users
            if (empty($recipients)) {
                $recipients = self::getProjectStakeholders($project);
            }

            foreach ($recipients as $recipient) {
                // Create database notification
                CustomNotification::create([
                    'user_id' => $recipient->id,
                    'from_user_id' => $fromUser->id,
                    'push_type' => 0,
                    'title' => $title,
                    'message' => $message,
                    'read' => false,
                    'object_id' => $project->id,
                    'object_type' => 'project',
                    'extra' => json_encode([
                        'type' => $type,
                        'project_name' => $project->name,
                        'project_reference' => $project->reference,
                    ])
                ]);
            }

            // Show a single in-app notification to the acting user only
            FilamentNotification::make()
                ->title($title)
                ->body($message)
                ->success()
                ->send();

            Log::info("Project notification sent", [
                'type' => $type,
                'project_id' => $project->id,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send project notification", [
                'error' => $e->getMessage(),
                'type' => $type,
                'project_id' => $project->id ?? null
            ]);
        }
    }

    /**
     * Send a request-related notification
     */
    public static function sendRequestNotification(
        string $type,
        string $title,
        string $message,
        Request $request,
        User $fromUser,
        array $recipients = []
    ): void {
        try {
            // If no recipients specified, notify relevant users based on request status
            if (empty($recipients)) {
                $recipients = self::getRequestStakeholders($request);
            }

            foreach ($recipients as $recipient) {
                // Create database notification
                CustomNotification::create([
                    'user_id' => $recipient->id,
                    'from_user_id' => $fromUser->id,
                    'push_type' => 0,
                    'title' => $title,
                    'message' => $message,
                    'read' => false,
                    'object_id' => $request->id,
                    'object_type' => 'request',
                    'extra' => json_encode([
                        'type' => $type,
                        'request_number' => $request->request_unique_number,
                        'current_status' => $request->current_status,
                    ])
                ]);
            }

            // Show a single in-app notification to the acting user only
            FilamentNotification::make()
                ->title($title)
                ->body($message)
                ->info()
                ->send();

            Log::info("Request notification sent", [
                'type' => $type,
                'request_id' => $request->id,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send request notification", [
                'error' => $e->getMessage(),
                'type' => $type,
                'request_id' => $request->id ?? null
            ]);
        }
    }

    /**
     * Send a contract-related notification
     */
    public static function sendContractNotification(
        string $type,
        string $title,
        string $message,
        Contract $contract,
        User $fromUser,
        array $recipients = []
    ): void {
        try {
            // If no recipients specified, notify all relevant users
            if (empty($recipients)) {
                $recipients = self::getContractStakeholders($contract);
            }

            foreach ($recipients as $recipient) {
                // Create database notification
                CustomNotification::create([
                    'user_id' => $recipient->id,
                    'from_user_id' => $fromUser->id,
                    'title' => $title,
                    'message' => $message,
                    'push_type' => 0,
                    'read' => false,
                    'object_id' => $contract->id,
                    'object_type' => 'contract',
                    'extra' => json_encode([
                        'type' => $type,
                        'contract_reference' => $contract->reference,
                        'signed_by' => $contract->signed_by,
                    ])
                ]);
            }

            // Show a single in-app notification to the acting user only
            FilamentNotification::make()
                ->title($title)
                ->body($message)
                ->warning()
                ->send();

            Log::info("Contract notification sent", [
                'type' => $type,
                'contract_id' => $contract->id,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send contract notification", [
                'error' => $e->getMessage(),
                'type' => $type,
                'contract_id' => $contract->id ?? null
            ]);
        }
    }

    /**
     * Send a general system notification
     */
    public static function sendSystemNotification(
        string $type,
        string $title,
        string $message,
        User $fromUser,
        array $recipients = []
    ): void {
        try {
            // If no recipients specified, notify all users
            if (empty($recipients)) {
                $recipients = User::all();
            }

            foreach ($recipients as $recipient) {
                // Create database notification
                CustomNotification::create([
                    'user_id' => $recipient->id,
                    'from_user_id' => $fromUser->id,
                    'title' => $title,
                    'message' => $message,
                    'push_type' => 0,
                    'read' => false,
                    'object_id' => null,
                    'object_type' => 'system',
                    'extra' => json_encode([
                        'type' => $type,
                    ])
                ]);
            }

            // Show a single in-app notification to the acting user only
            FilamentNotification::make()
                ->title($title)
                ->body($message)
                ->info()
                ->send();

            Log::info("System notification sent", [
                'type' => $type,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error("Failed to send system notification", [
                'error' => $e->getMessage(),
                'type' => $type
            ]);
        }
    }

    /**
     * Get stakeholders for a project
     */
    private static function getProjectStakeholders(Project $project): array
    {
        $stakeholders = [];

        // Add project owner
        if ($project->user) {
            $stakeholders[] = $project->user;
        }

        // Add project managers
        $projectManagers = User::where('type', 'project_manager')->get();
        foreach ($projectManagers as $manager) {
            $stakeholders[] = $manager;
        }

        // Add super admins
        $superAdmins = User::role('Super Admin')->get();
        foreach ($superAdmins as $admin) {
            $stakeholders[] = $admin;
        }

        return collect($stakeholders)->unique('id')->values()->toArray();
    }

    /**
     * Get stakeholders for a request
     */
    private static function getRequestStakeholders(Request $request): array
    {
        $stakeholders = [];

        // Add request owner
        if ($request->user) {
            $stakeholders[] = $request->user;
        }

        // Add project owner if different from request owner
        if ($request->project && $request->project->user && $request->project->user->id !== $request->user->id) {
            $stakeholders[] = $request->project->user;
        }

        // Add validators based on current status
        $flow = config('request-flow.flow', []);
        $currentStep = $flow[$request->current_status] ?? null;
        if ($currentStep && isset($currentStep['role'])) {
            $validators = User::role($currentStep['role'])->get();
            foreach ($validators as $validator) {
                $stakeholders[] = $validator;
            }
        }

        // Add super admins
        $superAdmins = User::role('Super Admin')->get();
        foreach ($superAdmins as $admin) {
            $stakeholders[] = $admin;
        }

        return collect($stakeholders)->unique('id')->values()->toArray();
    }

    /**
     * Get stakeholders for a contract
     */
    private static function getContractStakeholders(Contract $contract): array
    {
        $stakeholders = [];

        // Add project stakeholders
        if ($contract->project) {
            $stakeholders = array_merge($stakeholders, self::getProjectStakeholders($contract->project));
        }

        // Add contract-specific users (e.g., signers)
        // This can be extended based on your contract model

        return collect($stakeholders)->unique('id')->values()->toArray();
    }
}
