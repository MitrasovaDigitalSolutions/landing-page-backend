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

    public function test_it_seeds_single_mitra_pos_product_for_teknologi_only(): void
    {
        $ksp = Site::where('slug', 'ksp')->firstOrFail();
        $kspServices = Service::where('site_id', $ksp->id)->count();

        Artisan::call('cms:seed-teknologi-products');

        $site = Site::where('slug', 'teknologi')->firstOrFail();

        $this->assertSame('Mitra Sejati Digital Solutions', $site->name);
        $this->assertSame(1, ServiceType::where('site_id', $site->id)->count());
        $this->assertSame(1, Service::where('site_id', $site->id)->count());
        $this->assertSame(0, ServiceType::where('site_id', $site->id)->whereIn('slug', ['web-mobile-development', 'erp-crm'])->count());

        $product = Service::where('site_id', $site->id)->where('slug', 'mitra-pos')->firstOrFail();
        $this->assertSame(40000, $product->price);
        $this->assertSame('/bulan (mulai dari)', $product->price_note);
        $this->assertTrue($product->is_featured);
        $this->assertCount(4, $product->images);
        Storage::disk('public')->assertExists($product->images[0]);
        $this->assertNotNull($product->pricing_file_path);
        Storage::disk('public')->assertExists($product->pricing_file_path);
        $this->assertNotNull($product->pricing_file_url);

        $this->assertSame(
            'Mitra Sejati Digital Solutions',
            SiteSetting::where('site_id', $site->id)->where('group', 'general')->where('key', 'site_title')->value('value')
        );

        $page = Page::where('site_id', $site->id)->where('slug', 'produk')->firstOrFail();
        $this->assertTrue($page->sections()->where('key', 'hero')->exists());

        $home = Page::where('site_id', $site->id)->where('slug', 'home')->firstOrFail();
        $hero = $home->sections()->where('key', 'hero')->firstOrFail();
        $this->assertSame('banners/teknologi-hero.jpg', $hero->image_path);
        Storage::disk('public')->assertExists($hero->image_path);

        $profil = Page::where('site_id', $site->id)->where('slug', 'profil')->firstOrFail();
        $this->assertTrue($profil->sections()->where('key', 'about')->exists());

        $this->assertSame($kspServices, Service::where('site_id', $ksp->id)->count());
    }

    public function test_it_is_idempotent(): void
    {
        Artisan::call('cms:seed-teknologi-products');
        Artisan::call('cms:seed-teknologi-products');

        $site = Site::where('slug', 'teknologi')->firstOrFail();

        $this->assertSame(1, ServiceType::where('site_id', $site->id)->count());
        $this->assertSame(1, Service::where('site_id', $site->id)->count());
        $this->assertSame(1, Page::where('site_id', $site->id)->where('slug', 'produk')->count());
    }
}
