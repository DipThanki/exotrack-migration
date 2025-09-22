<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Request;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_document_upload_functionality()
    {
        Storage::fake('s3');
        
        $user = User::factory()->create();
        $request = Request::factory()->create();
        
        $file = UploadedFile::fake()->create('document.pdf', 100);
        
        $response = $this->actingAs($user)
            ->postJson(route('documents.store'), [
                'file' => $file,
                'request_id' => $request->id,
                'user_id' => $user->id,
                'title' => 'Test Document',
                'description' => 'This is a test document',
                'note' => 'Test note'
            ]);
        
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Document uploaded successfully'
            ]);
        
        $this->assertDatabaseHas('documents', [
            'request_id' => $request->id,
            'user_id' => $user->id,
            'title' => 'Test Document',
            'description' => 'This is a test document',
            'note' => 'Test note'
        ]);
        
        Storage::disk('s3')->assertExists('uploads/document/' . $file->hashName());
    }
    
    public function test_document_upload_validation()
    {
        $user = User::factory()->create();
        $request = Request::factory()->create();
        
        $response = $this->actingAs($user)
            ->postJson(route('documents.store'), [
                'request_id' => $request->id,
                'user_id' => $user->id,
                // Missing required fields
            ]);
        
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Validation failed'
            ]);
    }
}
