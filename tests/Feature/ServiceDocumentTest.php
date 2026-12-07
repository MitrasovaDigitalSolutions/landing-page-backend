<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    private function headers(): array
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@mitrasova.com',
            'password' => 'password123',
        ])->json('data.token');

        return ['Authorization' => 'Bearer ' . $token, 'X-Site-Key' => 'ksp', 'Accept' => 'application/json'];
    }

    public function test_document_is_stored_and_exposed_publicly(): void
    {
        $service = Service::where('site_id', Site::where('slug', 'ksp')->firstOrFail()->id)->firstOrFail();

        $response = $this->withHeaders($this->headers())
            ->post("/api/v1/admin/services/{$service->id}", [
                '_method' => 'PUT',
                'document' => UploadedFile::fake()->create('pricing-guide.pdf', 120, 'application/pdf'),
            ])
            ->assertStatus(200);

        $path = $response->json('data.document_path');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertNotNull($response->json('data.document_url'));

        $this->withHeader('X-Site-Key', 'ksp')
            ->getJson("/api/v1/services/{$service->slug}")
            ->assertStatus(200)
            ->assertJsonPath('data.document_url', $response->json('data.document_url'));
    }

    public function test_document_type_is_validated_and_can_be_removed(): void
    {
        $service = Service::where('site_id', Site::where('slug', 'ksp')->firstOrFail()->id)->firstOrFail();

        $this->withHeaders($this->headers())
            ->post("/api/v1/admin/services/{$service->id}", [
                '_method' => 'PUT',
                'document' => UploadedFile::fake()->create('installer.exe', 5, 'application/octet-stream'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['document']);

        $this->withHeaders($this->headers())
            ->post("/api/v1/admin/services/{$service->id}", [
                '_method' => 'PUT',
                'document' => UploadedFile::fake()->create('guide.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ])
            ->assertStatus(200);

        $this->withHeaders($this->headers())
            ->putJson("/api/v1/admin/services/{$service->id}", ['remove_document' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.document_path', null)
            ->assertJsonPath('data.document_url', null);
    }
}
