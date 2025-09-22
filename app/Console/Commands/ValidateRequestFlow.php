<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ValidateRequestFlow extends Command
{
    protected $signature = 'test:validate-flow';
    protected $description = 'Validate the request flow configuration for potential issues';

    public function handle()
    {
        $this->info('Starting Request Flow Validation...');
        
        $flow = config('request-flow.flow');
        $decisionPoints = config('request-flow.decision_points');
        $errors = [];
        $warnings = [];
        
        $this->info('Flow Configuration:');
        $this->table(['Stage', 'Role', 'Next Status', 'Decision Based'], 
            collect($flow)->map(function($config, $stage) {
                return [
                    $stage,
                    $config['role'] ?? 'N/A',
                    is_array($config['next_status'] ?? null) ? implode(', ', $config['next_status']) : ($config['next_status'] ?? 'N/A'),
                    isset($config['decision_based']) && $config['decision_based'] ? 'Yes' : 'No'
                ];
            })->toArray()
        );

        // Test 1: Check if all decision-based stages have corresponding decision points
        $this->info("\n--- Test 1: Decision Points Validation ---");
        foreach ($flow as $stage => $config) {
            if (isset($config['decision_based']) && $config['decision_based']) {
                if (!isset($decisionPoints[$stage])) {
                    $errors[] = "Stage '{$stage}' is marked as decision_based but has no decision points defined";
                    $this->error("❌ Stage '{$stage}' is marked as decision_based but has no decision points defined");
                } else {
                    $this->info("✅ Stage '{$stage}' has decision points defined");
                    
                    // Test if decision points lead to valid stages
                    foreach ($decisionPoints[$stage] as $action => $nextStage) {
                        if (!isset($flow[$nextStage])) {
                            $errors[] = "Decision point '{$action}' in stage '{$stage}' leads to invalid stage '{$nextStage}'";
                            $this->error("❌ Decision point '{$action}' in stage '{$stage}' leads to invalid stage '{$nextStage}'");
                        }
                    }
                }
            }
        }

        // Test 2: Check if all next_status references exist in flow
        $this->info("\n--- Test 2: Next Status Validation ---");
        foreach ($flow as $stage => $config) {
            if (isset($config['next_status'])) {
                $nextStatuses = is_array($config['next_status']) ? $config['next_status'] : [$config['next_status']];
                foreach ($nextStatuses as $nextStatus) {
                    if ($nextStatus && !isset($flow[$nextStatus])) {
                        $errors[] = "Stage '{$stage}' references non-existent next status '{$nextStatus}'";
                        $this->error("❌ Stage '{$stage}' references non-existent next status '{$nextStatus}'");
                    } else if ($nextStatus) {
                        $this->info("✅ Stage '{$stage}' -> '{$nextStatus}' is valid");
                    }
                }
            }
        }

        // Test 3: Check for circular references
        $this->info("\n--- Test 3: Circular Reference Check ---");
        foreach ($flow as $stage => $config) {
            $visited = [];
            if ($this->hasCircularReference($stage, $flow, $visited)) {
                $warnings[] = "Potential circular reference detected starting from stage '{$stage}'";
                $this->warn("⚠️ Potential circular reference detected starting from stage '{$stage}'");
            }
        }

        // Test 4: Validate decision points consistency
        $this->info("\n--- Test 4: Decision Points Consistency ---");
        foreach ($decisionPoints as $stage => $decisions) {
            if (!isset($flow[$stage])) {
                $warnings[] = "Decision points defined for non-existent stage '{$stage}'";
                $this->warn("⚠️ Decision points defined for non-existent stage '{$stage}'");
            } else {
                $stageConfig = $flow[$stage];
                if (!isset($stageConfig['decision_based']) || !$stageConfig['decision_based']) {
                    $warnings[] = "Decision points defined for stage '{$stage}' but stage is not marked as decision_based";
                    $this->warn("⚠️ Decision points defined for stage '{$stage}' but stage is not marked as decision_based");
                }
                
                // Check if decision outcomes match next_status array
                if (isset($stageConfig['next_status']) && is_array($stageConfig['next_status'])) {
                    $nextStatuses = $stageConfig['next_status'];
                    $decisionOutcomes = array_values($decisions);
                    
                    foreach ($decisionOutcomes as $outcome) {
                        if (!in_array($outcome, $nextStatuses)) {
                            $warnings[] = "Decision outcome '{$outcome}' in stage '{$stage}' not listed in next_status array";
                            $this->warn("⚠️ Decision outcome '{$outcome}' in stage '{$stage}' not listed in next_status array");
                        }
                    }
                }
            }
        }

        // Test 5: Simulate common action scenarios
        $this->info("\n--- Test 5: Common Action Scenarios ---");
        $testScenarios = [
            ['stage' => 'Secretariat Review', 'action' => 'approve'],
            ['stage' => 'Secretariat Review', 'action' => 'reject'],
            ['stage' => 'Secretariat Review', 'action' => 'request_info'],
            ['stage' => 'Coordinator Review', 'action' => 'validate'],
            ['stage' => 'Financial Review', 'action' => 'validate'],
            ['stage' => 'Ministerial Review', 'action' => 'approve'],
        ];

        foreach ($testScenarios as $scenario) {
            $stage = $scenario['stage'];
            $action = $scenario['action'];
            
            if (!isset($flow[$stage])) {
                $this->error("❌ Test scenario failed: Stage '{$stage}' does not exist");
                continue;
            }
            
            $stageConfig = $flow[$stage];
            
            if (isset($stageConfig['decision_based']) && $stageConfig['decision_based']) {
                if (isset($decisionPoints[$stage][$action])) {
                    $nextStage = $decisionPoints[$stage][$action];
                    $this->info("✅ Scenario: {$stage} + {$action} -> {$nextStage}");
                } else {
                    $this->error("❌ Scenario failed: {$stage} + {$action} -> No decision point found");
                    $errors[] = "Test scenario failed: Stage '{$stage}' with action '{$action}' has no decision point";
                }
            }
        }

        // Summary
        $this->info("\n" . str_repeat('=', 50));
        $this->info('VALIDATION SUMMARY');
        $this->info(str_repeat('=', 50));
        
        if (empty($errors) && empty($warnings)) {
            $this->info('✅ All validation tests passed! Flow configuration looks good.');
        } else {
            if (!empty($errors)) {
                $this->error('❌ Found ' . count($errors) . ' errors:');
                foreach ($errors as $error) {
                    $this->error('  - ' . $error);
                }
            }
            
            if (!empty($warnings)) {
                $this->warn('⚠️ Found ' . count($warnings) . ' warnings:');
                foreach ($warnings as $warning) {
                    $this->warn('  - ' . $warning);
                }
            }
        }

        return empty($errors) ? 0 : 1;
    }

    private function hasCircularReference($startStage, $flow, &$visited = [])
    {
        if (in_array($startStage, $visited)) {
            return true;
        }
        
        $visited[] = $startStage;
        
        if (!isset($flow[$startStage]['next_status'])) {
            return false;
        }
        
        $nextStatuses = is_array($flow[$startStage]['next_status']) 
            ? $flow[$startStage]['next_status'] 
            : [$flow[$startStage]['next_status']];
        
        foreach ($nextStatuses as $nextStatus) {
            if ($nextStatus && $this->hasCircularReference($nextStatus, $flow, $visited)) {
                return true;
            }
        }
        
        return false;
    }
}
