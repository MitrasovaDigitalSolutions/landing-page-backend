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
        $this->seedHomeContent($site);
        $this->removeLegacyDummyContent($site);
        $this->removeEmptyLegacyTypes($site);

        $type = $this->seedType($site);
        $this->seedProduct($site, $type);
        $this->seedProdukPage($site);
        $this->seedProfilPage($site);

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

    /** Konten beranda (hero + about) dengan foto tech/team open-source. */
    private function seedHomeContent(Site $site): void
    {
        $heroImage = $this->copyAsset('hero-tech.jpg', 'banners/teknologi-hero.jpg');
        $aboutImage = $this->copyAsset('about-team.jpg', 'banners/teknologi-about.jpg');

        $page = Page::where('site_id', $site->id)->where('slug', 'home')->first();

        if (! $page) {
            return;
        }

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'hero'],
            [
                'title' => 'Kasir Cepat. Stok Akurat. Bisnis Lebih Tenang.',
                'subtitle' => 'Mitra POS oleh Mitra Sejati Digital Solutions',
                'body' => 'Satu sistem untuk transaksi, inventori, dan laporan — dirancang untuk ritel dan F&B yang ingin tumbuh tanpa ribet.',
                'payload' => [
                    'cta_primary' => ['text' => 'Lihat Produk', 'url' => '/produk'],
                    'cta_secondary' => ['text' => 'Konsultasi Gratis', 'url' => 'https://wa.me/6281234567803'],
                ],
                'image_path' => $heroImage,
                'order' => 1,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'about'],
            [
                'title' => 'Dibangun oleh Praktisi, Dipakai Setiap Hari',
                'subtitle' => 'Tentang Mitra Sejati Digital Solutions',
                'body' => 'Kami bagian dari ekosistem Mitra Sejati yang sehari-hari menjalankan ritel, logistik, dan jasa. Karena itu Mitra POS dibuat untuk masalah nyata di lapangan: kasir yang cepat, stok yang jujur, dan laporan yang bisa langsung dipakai mengambil keputusan.',
                'payload' => [
                    'stats' => [
                        ['label' => 'Modul Add-on', 'value' => '11'],
                        ['label' => 'Paket Bisnis', 'value' => '4'],
                        ['label' => 'Pilihan Cloud', 'value' => '2'],
                        ['label' => 'Backup Data', 'value' => 'Harian'],
                    ],
                ],
                'image_path' => $aboutImage,
                'order' => 2,
                'is_active' => true,
            ]
        );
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
    private function removeEmptyLegacyTypes(Site $site): void
    {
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
        $pricing = $this->copyAsset('pricing-guide.pdf', 'services/teknologi/pricing/mitra-pos-pricing-guide.pdf');

        Service::updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'mitra-pos'],
            [
                'service_type_id' => $type->id,
                'name' => 'Mitra POS',
                'short_desc' => 'Kasir cepat, stok akurat, laporan realtime — satu sistem untuk ritel & F&B yang tumbuh bersama bisnis Anda.',
                'body' => "Mitra POS menyatukan kasir, inventori, pembelian, dan laporan keuangan dalam satu aplikasi yang ringan dipakai siapa saja di toko.\n"
                    . "Mulai Rp 40.000/bulan untuk lisensi pokok: transaksi kasir, scan barcode, cetak struk, dan katalog produk realtime sudah termasuk.\n"
                    . "Butuh lebih? Pilih paket siap pakai: Ritel Modern Rp 160.000/bln, Kafe & Kuliner Rp 180.000/bln, Multi-Store & Cabang Rp 300.000/bln, atau Ultimate (11 modul lengkap) Rp 510.000/bln.\n"
                    . "Semua paket tersedia skema tahunan dengan hemat 2 bulan. Data tersimpan aman di cloud dengan backup harian otomatis.",
                'features' => [
                    'Transaksi cepat: scan barcode, bayar, cetak struk — tanpa antre panjang',
                    'Stok akurat realtime: tahu barang laku, stok tipis, dan margin tiap produk',
                    'Laporan siap dibaca: laba kotor/bersih, tren penjualan, dan valuasi stok',
                    '11 modul modular: akuntansi, hutang-piutang, member, BOM, multi-cabang, dan lainnya',
                    'Cloud aman: backup harian otomatis, akses 24/7 dari mana saja',
                ],
                'price' => 40000,
                'price_note' => '/bulan (mulai dari)',
                'pricing_file_path' => $pricing,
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

    private function seedProfilPage(Site $site): void
    {
        $page = Page::firstOrCreate(
            ['site_id' => $site->id, 'slug' => 'profil'],
            [
                'title' => 'Tentang Kami',
                'meta_title' => 'Tentang Kami | Mitra Sejati Digital Solutions',
                'meta_desc' => 'Mitra Sejati Digital Solutions membangun sistem digital yang dipakai bisnis setiap hari.',
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'hero'],
            [
                'title' => 'Teknologi yang Lahir dari Operasional Nyata',
                'subtitle' => 'Tentang Mitra Sejati Digital Solutions',
                'body' => 'Kami membangun perangkat digital yang dipakai bisnis setiap hari — dari kasir dan inventori sampai aplikasi custom.',
                'order' => 0,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'about'],
            [
                'title' => 'Bukan Sekadar Vendor Software',
                'subtitle' => 'Bagian dari ekosistem Mitra Sejati',
                'body' => 'Mitra Sejati Digital Solutions adalah pilar teknologi grup Mitra Sejati. Kami membangun dan merawat sistem yang dipakai unit bisnis sendiri — ritel, logistik, percetakan, hingga jasa — lalu membuka pengalaman itu untuk bisnis lain. Prinsip kami sederhana: sistem harus cepat dipakai, jujur datanya, dan mudah dirawat.',
                'payload' => [
                    'stats' => [
                        ['label' => 'Modul Add-on', 'value' => '11'],
                        ['label' => 'Unit Bisnis', 'value' => '6'],
                        ['label' => 'Backup Data', 'value' => 'Harian'],
                    ],
                ],
                'order' => 1,
                'is_active' => true,
            ]
        );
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
