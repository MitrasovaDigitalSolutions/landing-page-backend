<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeknologiRollbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_rollback_removes_seeded_catalog_and_restores_original_state(): void
    {
        $ksp = Site::where('slug', 'ksp')->firstOrFail();
        $kspPages = Page::where('site_id', $ksp->id)->count();
        $kspServices = Service::where('site_id', $ksp->id)->count();
        $kspTypes = ServiceType::where('site_id', $ksp->id)->count();

        Artisan::call('cms:seed-teknologi-products');
        Artisan::call('cms:rollback-teknologi-seed');

        $site = Site::where('slug', 'teknologi')->firstOrFail();

        $this->assertSame($kspPages, Page::where('site_id', $ksp->id)->count());
        $this->assertSame($kspServices, Service::where('site_id', $ksp->id)->count());
        $this->assertSame($kspTypes, ServiceType::where('site_id', $ksp->id)->count());

        $this->assertSame('Mitra Sejati Digital Solution', $site->name);
        $this->assertSame(0, Service::where('site_id', $site->id)->count());
        $this->assertSame(0, ServiceType::where('site_id', $site->id)->where('slug', 'solusi-digital')->count());
        $this->assertSame(0, Page::where('site_id', $site->id)->whereIn('slug', ['produk', 'profil'])->count());

        $this->assertSame(2, ServiceType::where('site_id', $site->id)->count());
        $this->assertSame(1, ServiceType::where('site_id', $site->id)->where('slug', 'web-mobile-development')->count());
        $this->assertSame(1, ServiceType::where('site_id', $site->id)->where('slug', 'erp-crm')->count());

        $home = Page::where('site_id', $site->id)->where('slug', 'home')->firstOrFail();
        $this->assertSame(
            'Transformasi Digital Cerdas: Web, Mobile Apps, dan Sistem Enterprise',
            $home->sections()->where('key', 'hero')->value('title')
        );
        $this->assertFalse($home->sections()->where('key', 'featured')->exists());

        $this->assertSame(
            'Mitrasova Digital Solutions',
            SiteSetting::where('site_id', $site->id)->where('group', 'general')->where('key', 'site_title')->value('value')
        );

        Storage::disk('public')->assertMissing('banners/teknologi-hero.jpg');
        Storage::disk('public')->assertMissing('services/teknologi/mitra-pos/kasir.png');
    }
}
