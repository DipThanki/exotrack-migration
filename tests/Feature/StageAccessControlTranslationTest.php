<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Request;
use App\Services\StageAccessControlService;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\App;

class StageAccessControlTranslationTest extends TestCase
{
    use RefreshDatabase;

    private $stageAccessService;
    private $user;
    private $request;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->stageAccessService = new StageAccessControlService();
        
        // Create roles
        Role::create(['name' => 'Super Admin']);
        Role::create(['name' => 'Secretariat']);
        Role::create(['name' => 'Coordinator']);
        
        // Create user with Secretariat role
        $this->user = User::factory()->create();
        $this->user->assignRole('Secretariat');
        
        // Create a test request
        $this->request = Request::factory()->create([
            'current_status' => 'Secretariat Review',
            'user_id' => $this->user->id
        ]);
        
        $this->actingAs($this->user);
    }

    /** @test */
    public function test_access_denied_translation_english()
    {
        App::setLocale('en');
        
        // Create user with wrong role for the stage
        $user = User::factory()->create();
        $user->assignRole('Coordinator'); // Wrong role for Secretariat Review stage
        $this->actingAs($user);
        
        // Test that translation keys exist
        $this->assertEquals('Access Denied', __('admin.access_denied'));
        $this->assertEquals('You do not have permission to perform actions on this stage.', __('admin.access_denied_stage'));
        $this->assertEquals('Insufficient permissions to perform this action.', __('admin.insufficient_permissions'));
    }

    /** @test */
    public function test_access_denied_translation_french()
    {
        App::setLocale('fr');
        
        // Create user with wrong role for the stage
        $user = User::factory()->create();
        $user->assignRole('Coordinator'); // Wrong role for Secretariat Review stage
        $this->actingAs($user);
        
        // Test that French translation keys exist
        $this->assertEquals('Accès refusé', __('admin.access_denied'));
        $this->assertEquals('Vous n\'avez pas la permission d\'effectuer des actions à cette étape.', __('admin.access_denied_stage'));
        $this->assertEquals('Permissions insuffisantes pour effectuer cette action.', __('admin.insufficient_permissions'));
    }

    /** @test */
    public function test_stage_access_control_service_methods()
    {
        // Test with user who has access
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Secretariat Review');
        $this->assertTrue($result);
        
        // Test with user who doesn't have access
        $coordinatorUser = User::factory()->create();
        $coordinatorUser->assignRole('Coordinator');
        $this->actingAs($coordinatorUser);
        
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Secretariat Review');
        $this->assertFalse($result);
        
        // Test comment section hiding
        $shouldHide = $this->stageAccessService->shouldHideCommentSection('Secretariat Review');
        $this->assertTrue($shouldHide);
    }

    /** @test */
    public function test_super_admin_has_access_to_all_stages()
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');
        $this->actingAs($superAdmin);
        
        $stages = [
            'Secretariat Review',
            'Coordinator Review', 
            'Financial Review',
            'Ministerial Review'
        ];
        
        foreach ($stages as $stage) {
            $result = $this->stageAccessService->canUserPerformActionsOnStage($stage);
            $this->assertTrue($result, "Super Admin should have access to {$stage} stage");
        }
    }

    /** @test */
    public function test_ministerial_sub_stage_access()
    {
        // Create users with ministerial roles
        $fiscalAdvisor = User::factory()->create();
        $fiscalAdvisor->assignRole('Fiscal Advisor');
        
        $chiefOfStaff = User::factory()->create();
        $chiefOfStaff->assignRole('Chief of Staff');
        
        $minister = User::factory()->create();
        $minister->assignRole('Minister of Finance');
        
        // Test Fiscal Advisor access
        $this->actingAs($fiscalAdvisor);
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Ministerial Review', 'Fiscal Advisor Review');
        $this->assertTrue($result);
        
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Ministerial Review', 'Chief of Staff Review');
        $this->assertFalse($result);
        
        // Test Chief of Staff access
        $this->actingAs($chiefOfStaff);
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Ministerial Review', 'Chief of Staff Review');
        $this->assertTrue($result);
        
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Ministerial Review', 'Minister of Finance Review');
        $this->assertFalse($result);
        
        // Test Minister access
        $this->actingAs($minister);
        $result = $this->stageAccessService->canUserPerformActionsOnStage('Ministerial Review', 'Minister of Finance Review');
        $this->assertTrue($result);
    }

    /** @test */
    public function test_stage_access_info_method()
    {
        $accessInfo = $this->stageAccessService->getStageAccessInfo('Secretariat Review');
        
        $this->assertArrayHasKey('user_id', $accessInfo);
        $this->assertArrayHasKey('user_role', $accessInfo);
        $this->assertArrayHasKey('current_stage', $accessInfo);
        $this->assertArrayHasKey('has_access', $accessInfo);
        $this->assertArrayHasKey('allowed_roles', $accessInfo);
        $this->assertArrayHasKey('is_super_admin', $accessInfo);
        
        $this->assertEquals('Secretariat Review', $accessInfo['current_stage']);
        $this->assertTrue($accessInfo['has_access']);
        $this->assertContains('Secretariat', $accessInfo['allowed_roles']);
        $this->assertFalse($accessInfo['is_super_admin']);
    }

    /** @test */
    public function test_user_accessible_stages()
    {
        // Test Secretariat user
        $this->actingAs($this->user);
        $accessibleStages = $this->stageAccessService->getUserAccessibleStages();
        
        $this->assertContains('Secretariat Review', $accessibleStages);
        $this->assertContains('Calculation Notes Transmission', $accessibleStages);
        $this->assertContains('Transmission to Secretariat', $accessibleStages);
        
        // Test Coordinator user
        $coordinator = User::factory()->create();
        $coordinator->assignRole('Coordinator');
        $this->actingAs($coordinator);
        
        $accessibleStages = $this->stageAccessService->getUserAccessibleStages();
        $this->assertContains('Coordinator Review', $accessibleStages);
        $this->assertContains('Coordinator Final Validation', $accessibleStages);
    }
}
