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
 * Isi 1 produk "Mitra POS" untuk tenant "teknologi".
 * Idempotent; hanya menyentuh site teknologi. Tidak menghapus konten lain.
 * Tipe dummy kosong bawaan seeder (web-mobile-development, erp-crm) dihapus
 * karena tidak punya layanan — whitelist ketat, bukan delete massal.
 */
class SeedTeknologiProducts extends Command
{
    protected $signature = 'cms:seed-teknologi-products';

    protected $description = 'Isi produk Mitra POS (1 produk, 1 tipe) untuk tenant teknologi';

    private const ASSET_DIR = 'seeders/assets/teknologi';

    public function handle(): int
    {
        $site = Site::where('slug', 'teknologi')->first();

        if (! $site) {
            $this->error('Site "teknologi" tidak ditemukan.');

            return self::FAILURE;
        }

        $site->update(['name' => 'Mitra Sejati Digital Solutions']);

        $this->seedSettings($site);
        $this->fixHomeImages($site);
        $this->removeLegacyDummyContent($site);
        $this->removeEmptyLegacyTypes($site);

        $type = $this->seedType($site);
        $this->seedProduct($site, $type);
        $this->seedProdukPage($site);

        $this->info('Produk Mitra POS siap: 1 tipe, 1 layanan.');

        return self::SUCCESS;
    }

    private function seedSettings(Site $site): void
    {
        $settings = [
            ['general', 'site_title', 'Mitra Sejati Digital Solutions'],
            ['general', 'tagline', 'Solusi Terintegrasi Bisnis Ritel & F&B'],
            ['general', 'meta_keywords', 'mitra pos, point of sales, kasir, inventori, akuntansi, ritel, fnb'],
            ['services', 'layout', 'carousel'],
            ['legal', 'copyright', '© 2026 Mitra Sejati Digital Solutions. Seluruh hak cipta dilindungi.'],
            ['seo', 'meta_title', 'Mitra POS — Solusi Terintegrasi Bisnis Ritel & F&B'],
            ['seo', 'meta_description', 'Mitra POS: kasir cepat, inventori, akuntansi, dan modul bisnis modular untuk ritel & F&B.'],
        ];

        foreach ($settings as [$group, $key, $value]) {
            SiteSetting::updateOrCreate(
                ['site_id' => $site->id, 'group' => $group, 'key' => $key],
                ['value' => $value]
            );
        }
    }

    /** Ganti gambar hero/about yang menunjuk file hilang dengan screenshot produk. */
    private function fixHomeImages(Site $site): void
    {
        $hero = $this->copyAsset('dashboard.png', 'banners/teknologi-hero.png');
        $about = $this->copyAsset('kasir.png', 'banners/teknologi-about.png');

        $sections = PageSection::whereHas(
            'page',
            fn ($q) => $q->where('site_id', $site->id)->where('slug', 'home')
        )->whereIn('key', ['hero', 'about'])->get();

        foreach ($sections as $section) {
            if ($section->image_path && Storage::disk('public')->exists($section->image_path)) {
                continue;
            }

            $section->update(['image_path' => $section->key === 'hero' ? $hero : $about]);
        }
    }

    /**
     * Hapus layanan dummy bawaan seeder untuk tenant teknologi (whitelist slug + tipe legacy).
     * Hanya 3 slug yang dikenal dari DatabaseSeeder; konten lain tidak disentuh.
     */
    private function removeLegacyDummyContent(Site $site): void
    {
        Service::where('site_id', $site->id)
            ->whereIn('slug', ['custom-web-app-saas', 'mobile-app-android-ios', 'enterprise-resource-planning'])
            ->whereHas('serviceType', fn ($q) => $q->whereIn('slug', ['web-mobile-development', 'erp-crm']))
            ->delete();
    }

    /** Hapus 2 tipe dummy bawaan seeder hanya bila kosong (tanpa layanan). */
    private function removeEmptyLegacyTypes(Site $site): void    {
        $legacy = ServiceType::where('site_id', $site->id)
            ->whereIn('slug', ['web-mobile-development', 'erp-crm'])
            ->get();

        foreach ($legacy as $type) {
            if (! $type->services()->exists()) {
                $type->delete();
            }
        }
    }

    private function seedType(Site $site): ServiceType
    {
        return ServiceType::updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'mitra-pos'],
            [
                'name' => 'Mitra POS',
                'description' => 'Point of Sales & Modular Add-on untuk bisnis ritel dan F&B.',
                'icon' => 'store',
                'order' => 0,
            ]
        );
    }

    private function seedProduct(Site $site, ServiceType $type): void
    {
        $files = ['kasir.png', 'dashboard.png', 'kas-bank.png', 'neraca.png'];
        $images = array_values(array_filter(array_map(fn (string $file) => $this->copyAsset($file), $files)));

        Service::updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'mitra-pos'],
            [
                'service_type_id' => $type->id,
                'name' => 'Mitra POS',
                'short_desc' => 'Sistem POS modular untuk ritel & F&B: kasir cepat, inventori, dan 11 modul add-on.',
                'body' => "Lisensi pokok mulai Rp 40.000/bulan (bulanan) atau Rp 400.000/tahun.\n"
                    . "Paket bundle: Ritel Modern Rp 160.000/bln, Kafe & Kuliner Rp 180.000/bln, Multi-Store Rp 300.000/bln, Ultimate Rp 510.000/bln.\n"
                    . "11 modul add-on mulai Rp 30.000/bln; Cloud VPS mulai Rp 50.000/bln.",
                'features' => [
                    'Kasir cepat, scan barcode, cetak struk/nota, katalog produk realtime',
                    'Inventori dasar, stock opname, dan impor/ekspor data via Excel',
                    '11 modul add-on: akuntansi, aset, konsinyasi, hutang-piutang, pengeluaran, member, produksi (BOM), pembelian, laporan, multi-cabang',
                    'Paket siap pakai: Ritel Modern, Kafe & Kuliner, Multi-Store, Ultimate',
                    'Cloud VPS 2GB / 4GB dengan backup harian otomatis',
                ],
                'price' => 40000,
                'price_note' => '/bulan (mulai dari)',
                'thumbnail_path' => $images[0] ?? null,
                'images' => $images ?: null,
                'is_featured' => true,
                'is_active' => true,
                'order' => 0,
            ]
        );
    }

    private function seedProdukPage(Site $site): void
    {
        $page = Page::firstOrCreate(
            ['site_id' => $site->id, 'slug' => 'produk'],
            [
                'title' => 'Produk & Solusi',
                'meta_title' => 'Produk & Solusi | Mitra Sejati Digital Solutions',
                'meta_desc' => 'Mitra POS: sistem kasir, inventori, dan modul bisnis modular untuk ritel & F&B.',
                'is_active' => true,
            ]
        );

        if ($page->sections()->where('key', 'hero')->exists()) {
            return;
        }

        PageSection::create([
            'page_id' => $page->id,
            'key' => 'hero',
            'title' => 'Mitra POS',
            'subtitle' => 'Point of Sales & Modular Add-on',
            'body' => 'Fondasi utama sistem POS yang mencakup manajemen kasir cepat & inventori dasar. Tambahkan modul atau pilih paket sesuai skala bisnis Anda.',
            'order' => 0,
            'is_active' => true,
        ]);
    }

    /** Salin aset dari repo ke storage publik (tidak menimpa file yang sudah ada). */
    private function copyAsset(string $file, ?string $target = null): ?string
    {
        $source = database_path(self::ASSET_DIR . '/' . $file);

        if (! is_file($source)) {
            return null;
        }

        $target ??= 'services/teknologi/mitra-pos/' . $file;

        if (! Storage::disk('public')->exists($target)) {
            Storage::disk('public')->put($target, file_get_contents($source));
        }

        return $target;
    }
}
