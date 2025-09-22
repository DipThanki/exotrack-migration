<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Request;
use App\Services\StageAccessControlService;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StageAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles that match the ones in your seeder
        $roles = [
            'Super Admin',
            'Secretariat', 
            'Coordinator',
            'Financial Authorities',
            'DTMF Assistant',
            'DTMF Officers', 
            'DTMF Delegate',
            'Fiscal Advisor',
            'Chief of Staff',
            'Minister of Finance'
        ];
        
        foreach ($roles as $roleName) {
            Role::create(['name' => $roleName, 'guard_name' => 'web']);
        }
    }

    /** @test */
    public function super_admin_has_access_to_all_stages()
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        
        // Test all stages
        $stages = [
            'Secretariat Review',
            'Coordinator Review', 
            'Financial Review',
            'Calculation Notes Transmission',
            'FO Preparation',
            'Transmission to Secretariat',
            'Coordinator Final Validation',
            'Ministerial Review'
        ];
        
        foreach ($stages as $stage) {
            $this->assertTrue(
                $service->canUserPerformActionsOnStage($stage),
                "Super Admin should have access to {$stage}"
            );
        }
    }

    /** @test */
    public function secretariat_only_has_access_to_secretariat_stages()
    {
        $user = User::factory()->create();
        $user->assignRole('Secretariat');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        
        // Should have access to these stages
        $allowedStages = [
            'Secretariat Review',
            'Calculation Notes Transmission', 
            'Transmission to Secretariat'
        ];
        
        foreach ($allowedStages as $stage) {
            $this->assertTrue(
                $service->canUserPerformActionsOnStage($stage),
                "Secretariat should have access to {$stage}"
            );
        }
        
        // Should NOT have access to these stages
        $deniedStages = [
            'Coordinator Review',
            'Financial Review',
            'FO Preparation',
            'Coordinator Final Validation',
            'Ministerial Review'
        ];
        
        foreach ($deniedStages as $stage) {
            $this->assertFalse(
                $service->canUserPerformActionsOnStage($stage),
                "Secretariat should NOT have access to {$stage}"
            );
        }
    }

    /** @test */
    public function coordinator_only_has_access_to_coordinator_stages()
    {
        $user = User::factory()->create();
        $user->assignRole('Coordinator');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        
        // Should have access to these stages
        $allowedStages = [
            'Coordinator Review',
            'Coordinator Final Validation'
        ];
        
        foreach ($allowedStages as $stage) {
            $this->assertTrue(
                $service->canUserPerformActionsOnStage($stage),
                "Coordinator should have access to {$stage}"
            );
        }
        
        // Should NOT have access to these stages
        $deniedStages = [
            'Secretariat Review',
            'Financial Review',
            'Calculation Notes Transmission',
            'FO Preparation',
            'Transmission to Secretariat',
            'Ministerial Review'
        ];
        
        foreach ($deniedStages as $stage) {
            $this->assertFalse(
                $service->canUserPerformActionsOnStage($stage),
                "Coordinator should NOT have access to {$stage}"
            );
        }
    }

    /** @test */
    public function financial_authorities_have_access_to_financial_stages()
    {
        $user = User::factory()->create();
        $user->assignRole('Financial Authorities');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        
        // Should have access to these stages
        $allowedStages = [
            'Financial Review',
            'FO Preparation'
        ];
        
        foreach ($allowedStages as $stage) {
            $this->assertTrue(
                $service->canUserPerformActionsOnStage($stage),
                "Financial Authorities should have access to {$stage}"
            );
        }
        
        // Should NOT have access to these stages
        $deniedStages = [
            'Secretariat Review',
            'Coordinator Review',
            'Calculation Notes Transmission',
            'Transmission to Secretariat',
            'Coordinator Final Validation',
            'Ministerial Review'
        ];
        
        foreach ($deniedStages as $stage) {
            $this->assertFalse(
                $service->canUserPerformActionsOnStage($stage),
                "Financial Authorities should NOT have access to {$stage}"
            );
        }
    }

    /** @test */
    public function comment_section_is_hidden_when_user_has_no_access()
    {
        $user = User::factory()->create();
        $user->assignRole('Secretariat');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        
        // Should be hidden for stages they don't have access to
        $this->assertTrue(
            $service->shouldHideCommentSection('Coordinator Review'),
            "Comment section should be hidden for Secretariat user on Coordinator Review stage"
        );
        
        // Should NOT be hidden for stages they have access to
        $this->assertFalse(
            $service->shouldHideCommentSection('Secretariat Review'),
            "Comment section should NOT be hidden for Secretariat user on Secretariat Review stage"
        );
    }

    /** @test */
    public function ministerial_roles_have_access_to_ministerial_review()
    {
        $roles = ['Fiscal Advisor', 'Chief of Staff', 'Minister of Finance'];
        
        foreach ($roles as $roleName) {
            $user = User::factory()->create();
            $user->assignRole($roleName);
            
            $this->actingAs($user);
            
            $service = new StageAccessControlService();
            
            $this->assertTrue(
                $service->canUserPerformActionsOnStage('Ministerial Review'),
                "{$roleName} should have access to Ministerial Review"
            );
        }
    }

    /** @test */
    public function get_accessible_stages_returns_correct_stages_for_user()
    {
        $user = User::factory()->create();
        $user->assignRole('Secretariat');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        $accessibleStages = $service->getUserAccessibleStages();
        
        $expectedStages = [
            'Secretariat Review',
            'Calculation Notes Transmission',
            'Transmission to Secretariat'
        ];
        
        $this->assertEquals(sort($expectedStages), sort($accessibleStages));
    }

    /** @test */
    public function stage_access_info_returns_correct_information()
    {
        $user = User::factory()->create(['name' => 'Test User']);
        $user->assignRole('Coordinator');
        
        $this->actingAs($user);
        
        $service = new StageAccessControlService();
        $info = $service->getStageAccessInfo('Coordinator Review');
        
        $this->assertEquals($user->id, $info['user_id']);
        $this->assertEquals('Coordinator', $info['user_role']);
        $this->assertEquals('Coordinator Review', $info['current_stage']);
        $this->assertTrue($info['has_access']);
        $this->assertContains('Coordinator', $info['allowed_roles']);
        $this->assertFalse($info['is_super_admin']);
    }
}
