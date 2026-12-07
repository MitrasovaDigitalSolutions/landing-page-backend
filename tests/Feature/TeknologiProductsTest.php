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

class TeknologiProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('public');
    }

    public function test_it_seeds_two_services_and_content_pages_for_teknologi_only(): void
    {
        $ksp = Site::where('slug', 'ksp')->firstOrFail();
        $kspServices = Service::where('site_id', $ksp->id)->count();
        $kspPages = Page::where('site_id', $ksp->id)->count();

        Artisan::call('cms:seed-teknologi-products');

        $site = Site::where('slug', 'teknologi')->firstOrFail();

        $this->assertSame(1, ServiceType::where('site_id', $site->id)->count());
        $this->assertSame(1, ServiceType::where('site_id', $site->id)->where('slug', 'solusi-digital')->count());
        $this->assertSame(2, Service::where('site_id', $site->id)->count());
        $this->assertSame(0, ServiceType::where('site_id', $site->id)->whereIn('slug', ['web-mobile-development', 'erp-crm'])->count());

        $pos = Service::where('site_id', $site->id)->where('slug', 'mitra-pos')->firstOrFail();
        $this->assertSame(40000, $pos->price);
        $this->assertSame('/bulan (mulai dari)', $pos->price_note);
        $this->assertTrue($pos->is_featured);
        $this->assertCount(4, $pos->images);
        Storage::disk('public')->assertExists($pos->images[0]);
        $this->assertNull($pos->document_path);

        $landing = Service::where('site_id', $site->id)->where('slug', 'landing-page')->firstOrFail();
        $this->assertNull($landing->price);
        $this->assertStringContainsString('hubungi admin', $landing->short_desc);

        $home = Page::where('site_id', $site->id)->where('slug', 'home')->firstOrFail();
        $hero = $home->sections()->where('key', 'hero')->firstOrFail();
        $this->assertSame('Solusi Digital untuk Bisnis yang Bertumbuh', $hero->title);
        $this->assertSame('banners/teknologi-hero.jpg', $hero->image_path);
        Storage::disk('public')->assertExists($hero->image_path);
        $this->assertTrue($home->sections()->where('key', 'featured')->exists());

        $produk = Page::where('site_id', $site->id)->where('slug', 'produk')->firstOrFail();
        $this->assertTrue($produk->sections()->where('key', 'hero')->exists());
        $this->assertTrue($produk->sections()->where('key', 'cta')->exists());

        $profil = Page::where('site_id', $site->id)->where('slug', 'profil')->firstOrFail();
        foreach (['hero', 'sejarah', 'visi-misi', 'values'] as $key) {
            $this->assertTrue($profil->sections()->where('key', $key)->exists(), "section {$key} missing");
        }
        $sejarah = $profil->sections()->where('key', 'sejarah')->firstOrFail();
        $this->assertFalse($sejarah->is_active);
        $this->assertNull($sejarah->body);

        $this->assertSame('carousel', SiteSetting::where('site_id', $site->id)->where('group', 'services')->where('key', 'layout')->value('value'));

        $modules = SiteSetting::where('site_id', $site->id)->where('group', 'modules')->where('key', 'is_active')->firstOrFail()->value;
        $this->assertTrue($modules['services']);
        $this->assertTrue($modules['contact']);
        $this->assertFalse($modules['careers']);
        $this->assertFalse($modules['news']);

        $this->assertSame(
            'Mitra Sejati Digital Solutions',
            SiteSetting::where('site_id', $site->id)->where('group', 'general')->where('key', 'site_title')->value('value')
        );

        $this->assertSame($kspServices, Service::where('site_id', $ksp->id)->count());
        $this->assertSame($kspPages, Page::where('site_id', $ksp->id)->count());
    }

    public function test_it_is_idempotent(): void
    {
        Artisan::call('cms:seed-teknologi-products');
        Artisan::call('cms:seed-teknologi-products');

        $site = Site::where('slug', 'teknologi')->firstOrFail();

        $this->assertSame(1, ServiceType::where('site_id', $site->id)->count());
        $this->assertSame(2, Service::where('site_id', $site->id)->count());
        $this->assertSame(1, Page::where('site_id', $site->id)->where('slug', 'produk')->count());
        $this->assertSame(1, Page::where('site_id', $site->id)->where('slug', 'profil')->count());
        $this->assertSame(1, Page::where('site_id', $site->id)->where('slug', 'home')->count());
    }
}
