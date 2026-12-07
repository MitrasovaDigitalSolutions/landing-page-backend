<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Service;
use App\Models\ServiceType;
use App\Models\Site;
use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Batalkan isi konten yang pernah ditambahkan cms:seed-teknologi-products.
 * Whitelist ketat: hanya menyentuh baris/file yang dibuat command tersebut.
 */
class RollbackTeknologiSeed extends Command
{
    protected $signature = 'cms:rollback-teknologi-seed {--dry-run}';

    protected $description = 'Rollback konten Mitra POS yang pernah diseed ke tenant teknologi';

    public function handle(): int
    {
        $site = Site::where('slug', 'teknologi')->first();

        if (! $site) {
            $this->error('Site "teknologi" tidak ditemukan.');

            return self::FAILURE;
        }

        $services = Service::where('site_id', $site->id)->where('slug', 'mitra-pos')->count();
        $types = ServiceType::where('site_id', $site->id)->where('slug', 'mitra-pos')->count();
        $pages = Page::where('site_id', $site->id)->whereIn('slug', ['produk', 'profil'])->count();

        $files = [
            'banners/teknologi-hero.jpg',
            'banners/teknologi-about.jpg',
            'banners/teknologi-hero.png',
            'banners/teknologi-about.png',
            'services/teknologi/mitra-pos/kasir.png',
            'services/teknologi/mitra-pos/dashboard.png',
            'services/teknologi/mitra-pos/kas-bank.png',
            'services/teknologi/mitra-pos/neraca.png',
            'services/teknologi/documents/mitra-pos-pricing-guide.pdf',
            'services/teknologi/pricing/mitra-pos-pricing-guide.pdf',
        ];

        $this->line("services={$services} types={$types} pages={$pages} files=" . count($files));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        Service::where('site_id', $site->id)->where('slug', 'mitra-pos')->delete();
        ServiceType::where('site_id', $site->id)->where('slug', 'mitra-pos')->delete();
        Page::where('site_id', $site->id)->whereIn('slug', ['produk', 'profil'])->delete();

        foreach ($files as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $site->update(['name' => 'Mitra Sejati Digital Solution']);

        $settings = [
            ['general', 'site_title', 'Mitrasova Digital Solutions'],
            ['general', 'tagline', 'Transformasi Digital Cerdas: Web, Mobile Apps, dan Sistem Enterprise'],
            ['general', 'meta_keywords', 'mitrasova, teknologi, layanan profesional'],
            ['services', 'layout', 'accordion'],
            ['legal', 'copyright', null],
            ['seo', 'meta_title', null],
            ['seo', 'meta_description', null],
        ];

        foreach ($settings as [$group, $key, $value]) {
            SiteSetting::updateOrCreate(
                ['site_id' => $site->id, 'group' => $group, 'key' => $key],
                ['value' => $value]
            );
        }

        $home = Page::where('site_id', $site->id)->where('slug', 'home')->first();

        if ($home) {
            PageSection::updateOrCreate(
                ['page_id' => $home->id, 'key' => 'hero'],
                [
                    'title' => 'Transformasi Digital Cerdas: Web, Mobile Apps, dan Sistem Enterprise',
                    'subtitle' => 'Mitrasova Digital Solutions',
                    'body' => 'Kami berkomitmen memberikan layanan unggulan dengan integritas tinggi dan inovasi berkelanjutan.',
                    'payload' => [
                        'cta_primary' => ['text' => 'Hubungi Kami', 'url' => '#contact'],
                        'cta_secondary' => ['text' => 'Lihat Layanan', 'url' => '#services'],
                    ],
                    'image_path' => 'banners/hero-teknologi.jpg',
                    'order' => 1,
                    'is_active' => true,
                ]
            );

            PageSection::updateOrCreate(
                ['page_id' => $home->id, 'key' => 'about'],
                [
                    'title' => 'Tentang Kami',
                    'subtitle' => 'Mengenal Mitrasova Digital Solutions',
                    'body' => 'Mitrasova Digital Solutions merupakan salah satu pilar bisnis Mitrasova yang bergerak dalam penyediaan layanan berkualitas tinggi dan berorientasi pada kepuasan pelanggan.',
                    'payload' => [
                        'stats' => [
                            ['label' => 'Klien Puas', 'value' => '1,500+'],
                            ['label' => 'Tahun Pengalaman', 'value' => '10+'],
                            ['label' => 'Tim Ahli', 'value' => '50+'],
                        ],
                    ],
                    'image_path' => 'banners/about-teknologi.jpg',
                    'order' => 2,
                    'is_active' => true,
                ]
            );
        }

        $legacyTypes = [
            ['web-mobile-development', 'Web & Mobile Development', 'Pengembangan aplikasi berbasis web modern dan mobile Android/iOS', 'folder', 1],
            ['erp-crm', 'ERP & CRM Solution', 'Solusi sistem informasi manajemen rantai pasok, inventori, dan akuntansi perusahaan', 'folder', 2],
        ];

        foreach ($legacyTypes as [$slug, $name, $description, $icon, $order]) {
            ServiceType::updateOrCreate(
                ['site_id' => $site->id, 'slug' => $slug],
                ['name' => $name, 'description' => $description, 'icon' => $icon, 'order' => $order]
            );
        }

        $this->info('Rollback selesai: produk, tipe, halaman, setting, dan file kembali ke kondisi awal.');

        return self::SUCCESS;
    }
}
