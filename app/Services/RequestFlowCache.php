<?php

namespace App\Services;

class RequestFlowCache
{
    private static $flowConfig = null;
    private static $decisionPoints = null;
    private static $statusColors = null;
    
    /**
     * Get cached flow configuration
     */
    public static function getFlow(): array
    {
        if (self::$flowConfig === null) {
            self::$flowConfig = config('request-flow.flow', []);
        }
        
        return self::$flowConfig;
    }
    
    /**
     * Get cached decision points configuration
     */
    public static function getDecisionPoints(): array
    {
        if (self::$decisionPoints === null) {
            self::$decisionPoints = config('request-flow.decision_points', []);
        }
        
        return self::$decisionPoints;
    }
    
    /**
     * Get cached status colors configuration
     */
    public static function getStatusColors(): array
    {
        if (self::$statusColors === null) {
            self::$statusColors = config('request-flow.status_colors', []);
        }
        
        return self::$statusColors;
    }
    
    /**
     * Get cached flow step for a given status
     */
    public static function getStep(string $status): ?array
    {
        $flow = self::getFlow();
        return $flow[$status] ?? null;
    }
    
    /**
     * Get all flow steps as keys
     */
    public static function getSteps(): array
    {
        return array_keys(self::getFlow());
    }
    
    /**
     * Clear all cached data (useful for testing or config changes)
     */
    public static function clearCache(): void
    {
        self::$flowConfig = null;
        self::$decisionPoints = null;
        self::$statusColors = null;
    }
    
    /**
     * Check if a status has decision-based flow
     */
    public static function isDecisionBased(string $status): bool
    {
        $step = self::getStep($status);
        return isset($step['decision_based']) && $step['decision_based'];
    }
    
    /**
     * Get available actions for a decision-based status
     */
    public static function getAvailableActions(string $status): array
    {
        $step = self::getStep($status);
        return $step['available_actions'] ?? [];
    }
    
    /**
     * Get next status for a given status
     */
    public static function getNextStatus(string $status)
    {
        $step = self::getStep($status);
        return $step['next_status'] ?? null;
    }
}
