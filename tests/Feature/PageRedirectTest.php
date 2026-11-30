<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function headers(): array
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@mitrasova.com',
            'password' => 'password123',
        ])->json('data.token');

        return ['Authorization' => 'Bearer ' . $token, 'X-Site-Key' => 'ksp', 'Accept' => 'application/json'];
    }

    public function test_redirect_page_requires_absolute_http_url(): void
    {
        $this->withHeaders($this->headers())
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Jadwal Bis',
                'is_redirect' => true,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['redirect_url']);

        $this->withHeaders($this->headers())
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Jadwal Bis',
                'is_redirect' => true,
                'redirect_url' => 'ftp://example.com/jadwal',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['redirect_url']);

        $this->withHeaders($this->headers())
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Jadwal Bis',
                'is_redirect' => true,
                'redirect_url' => '/produk',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['redirect_url']);
    }

    public function test_redirect_page_is_saved_and_exposed_publicly(): void
    {
        $url = 'https://crew.kspmitrasejatipersada.biz.id/jadwal';

        $response = $this->withHeaders($this->headers())
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Jadwal Bis',
                'is_redirect' => true,
                'redirect_url' => $url,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.is_redirect', true)
            ->assertJsonPath('data.redirect_url', $url);

        $this->assertDatabaseHas('pages', [
            'id' => $response->json('data.id'),
            'is_redirect' => true,
            'redirect_url' => $url,
        ]);

        $this->withHeader('X-Site-Key', 'ksp')
            ->getJson('/api/v1/pages')
            ->assertStatus(200)
            ->assertJsonFragment(['slug' => 'jadwal-bis', 'is_redirect' => true, 'redirect_url' => $url]);

        $this->withHeader('X-Site-Key', 'ksp')
            ->getJson('/api/v1/pages/jadwal-bis')
            ->assertStatus(200)
            ->assertJsonPath('data.is_redirect', true)
            ->assertJsonPath('data.redirect_url', $url);
    }

    public function test_switching_back_to_content_clears_redirect_url(): void
    {
        $id = $this->withHeaders($this->headers())
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Jadwal Bis',
                'is_redirect' => true,
                'redirect_url' => 'https://example.com/jadwal',
            ])
            ->assertStatus(201)
            ->json('data.id');

        $this->withHeaders($this->headers())
            ->putJson("/api/v1/admin/pages/{$id}", ['is_redirect' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.is_redirect', false)
            ->assertJsonPath('data.redirect_url', null);
    }

    public function test_redirect_page_cannot_have_sections(): void
    {
        $id = $this->withHeaders($this->headers())
            ->postJson('/api/v1/admin/pages', [
                'title' => 'Jadwal Bis',
                'is_redirect' => true,
                'redirect_url' => 'https://example.com/jadwal',
            ])
            ->assertStatus(201)
            ->json('data.id');

        $this->withHeaders($this->headers())
            ->postJson("/api/v1/admin/pages/{$id}/sections", [
                'key' => 'hero',
                'title' => 'Jadwal',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
