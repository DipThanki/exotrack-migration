<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Request;
use App\Models\User;

class TestDecisionActions extends Command
{
    protected $signature = 'test:decision-actions';
    protected $description = 'Test decision actions for different scenarios';

    public function handle()
    {
        $this->info('Testing Decision Action Scenarios...');
        
        $flow = config('request-flow.flow');
        $decisionPoints = config('request-flow.decision_points');
        
        // Test scenarios that might cause "invalid decision action" error
        $testCases = [
            // Valid scenarios
            ['status' => 'Secretariat Review', 'action' => 'approve', 'expected' => 'Coordinator Review'],
            ['status' => 'Secretariat Review', 'action' => 'reject', 'expected' => 'Rejected'],  
            ['status' => 'Secretariat Review', 'action' => 'request_info', 'expected' => 'Request Info'],
            ['status' => 'Coordinator Review', 'action' => 'validate', 'expected' => 'Financial Review'],
            ['status' => 'Financial Review', 'action' => 'validate', 'expected' => 'FO Preparation'],
            ['status' => 'Ministerial Review', 'action' => 'approve', 'expected' => 'Title Generation'],
            
            // Common problematic scenarios that might be sent from UI
            ['status' => 'Secretariat Review', 'action' => 'process', 'expected' => 'ERROR'],
            ['status' => 'Coordinator Review', 'action' => 'process', 'expected' => 'ERROR'],
            ['status' => 'Financial Review', 'action' => 'waiting_info', 'expected' => 'ERROR'],
            ['status' => 'FO Preparation', 'action' => 'approve', 'expected' => 'ERROR'], // Not decision based
            ['status' => 'Title Generation', 'action' => 'approve', 'expected' => 'ERROR'], // Not decision based
            
            // Non-existent actions
            ['status' => 'Secretariat Review', 'action' => 'invalid_action', 'expected' => 'ERROR'],
            ['status' => 'Coordinator Review', 'action' => 'forward', 'expected' => 'ERROR'],
        ];

        $this->table(['Status', 'Action', 'Expected', 'Result', 'Next Status'], 
            collect($testCases)->map(function($testCase) use ($flow, $decisionPoints) {
                $status = $testCase['status'];
                $action = $testCase['action'];
                $expected = $testCase['expected'];
                
                $result = $this->testDecisionAction($status, $action, $flow, $decisionPoints);
                
                return [
                    $status,
                    $action,
                    $expected,
                    $result['status'],
                    $result['next_status'] ?? 'N/A'
                ];
            })->toArray()
        );

        // Test blade template action generation
        $this->info("\n--- Testing Blade Template Action Generation ---");
        
        $testStatuses = ['Secretariat Review', 'Coordinator Review', 'Financial Review', 'FO Preparation', 'Ministerial Review'];
        
        foreach ($testStatuses as $currentStatus) {
            $this->info("Testing status: {$currentStatus}");
            
            $currentStep = $flow[$currentStatus] ?? null;
            if (!$currentStep) {
                $this->error("  ❌ Status not found in flow");
                continue;
            }
            
            $isDecisionBased = isset($currentStep['decision_based']) && $currentStep['decision_based'];
            $hasMultipleNextStates = is_array($currentStep['next_status'] ?? null);
            
            $this->info("  - Decision Based: " . ($isDecisionBased ? 'Yes' : 'No'));
            $this->info("  - Multiple Next States: " . ($hasMultipleNextStates ? 'Yes' : 'No'));
            
            if ($isDecisionBased && $hasMultipleNextStates) {
                if (isset($decisionPoints[$currentStatus])) {
                    $this->info("  - Available actions from decision points:");
                    foreach ($decisionPoints[$currentStatus] as $action => $nextStatus) {
                        $this->info("    * {$action} -> {$nextStatus}");
                    }
                } else {
                    $this->error("  ❌ No decision points found for decision-based stage");
                }
            } else {
                $this->info("  - Default actions: waiting_info, reject, process");
            }
            
            $this->line('');
        }

        return 0;
    }

    private function testDecisionAction($currentStatus, $selectedAction, $flow, $decisionPoints)
    {
        $step = $flow[$currentStatus] ?? null;
        
        if (!$step) {
            return ['status' => 'ERROR', 'error' => 'Invalid step'];
        }

        // Handle decision-based flows
        if (isset($step['decision_based']) && $step['decision_based']) {
            // For decision-based steps, use the decision points mapping
            if (isset($decisionPoints[$currentStatus][$selectedAction])) {
                $newStatus = $decisionPoints[$currentStatus][$selectedAction];
                return ['status' => 'SUCCESS', 'next_status' => $newStatus];
            } else {
                return [
                    'status' => 'ERROR', 
                    'error' => 'Invalid decision action',
                    'available_actions' => array_keys($decisionPoints[$currentStatus] ?? [])
                ];
            }
        } else {
            // Handle regular flow transitions
            switch ($selectedAction) {
                case 'waiting_info':
                    return ['status' => 'SUCCESS', 'next_status' => 'Request Info'];
                case 'reject':
                    return ['status' => 'SUCCESS', 'next_status' => 'Rejected'];
                case 'process':
                    $newStatus = is_array($step['next_status']) ? $step['next_status'][0] : $step['next_status'];
                    return ['status' => 'SUCCESS', 'next_status' => $newStatus];
                default:
                    return ['status' => 'ERROR', 'error' => 'Invalid action for non-decision stage'];
            }
        }
    }
}
