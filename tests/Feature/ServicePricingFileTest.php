<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServicePricingFileTest extends TestCase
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

    public function test_pdf_pricing_file_is_stored_and_exposed_publicly(): void
    {
        $service = Service::where('site_id', Site::where('slug', 'ksp')->firstOrFail()->id)->firstOrFail();

        $response = $this->withHeaders($this->headers())
            ->post("/api/v1/admin/services/{$service->id}", [
                '_method' => 'PUT',
                'pricing_file' => UploadedFile::fake()->create('pricing-guide.pdf', 120, 'application/pdf'),
            ])
            ->assertStatus(200);

        $path = $response->json('data.pricing_file_path');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
        $this->assertNotNull($response->json('data.pricing_file_url'));

        $this->withHeader('X-Site-Key', 'ksp')
            ->getJson("/api/v1/services/{$service->slug}")
            ->assertStatus(200)
            ->assertJsonPath('data.pricing_file_url', $response->json('data.pricing_file_url'));
    }

    public function test_pricing_file_must_be_pdf_and_can_be_removed(): void
    {
        $service = Service::where('site_id', Site::where('slug', 'ksp')->firstOrFail()->id)->firstOrFail();

        $this->withHeaders($this->headers())
            ->post("/api/v1/admin/services/{$service->id}", [
                '_method' => 'PUT',
                'pricing_file' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pricing_file']);

        $this->withHeaders($this->headers())
            ->post("/api/v1/admin/services/{$service->id}", [
                '_method' => 'PUT',
                'pricing_file' => UploadedFile::fake()->create('guide.pdf', 50, 'application/pdf'),
            ])
            ->assertStatus(200);

        $this->withHeaders($this->headers())
            ->putJson("/api/v1/admin/services/{$service->id}", ['remove_pricing_file' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.pricing_file_path', null)
            ->assertJsonPath('data.pricing_file_url', null);
    }
}
