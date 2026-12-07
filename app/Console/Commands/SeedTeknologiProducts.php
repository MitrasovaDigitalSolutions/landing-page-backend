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
 * Isi konten digital untuk tenant "teknologi" sesuai model CMS:
 * - 1 tipe layanan "Solusi Digital" berisi 2 layanan: Mitra POS & Landing Page
 * - halaman home (hero/about/featured), produk (hero/cta), profil (hero/sejarah/visi-misi/values)
 * - section key mengikuti renderer, payload mengikuti schema section_types
 * Idempotent, hanya site teknologi, tanpa menghapus konten lain.
 */
class SeedTeknologiProducts extends Command
{
    protected $signature = 'cms:seed-teknologi-products';

    protected $description = 'Isi konten Mitra Sejati Digital Solutions (2 layanan + halaman) untuk tenant teknologi';

    private const ASSET_DIR = 'seeders/assets/teknologi';

    public function handle(): int
    {
        $site = Site::where('slug', 'teknologi')->first();

        if (! $site) {
            $this->error('Site "teknologi" tidak ditemukan.');

            return self::FAILURE;
        }

        $site->update(['name' => 'Mitra Sejati Digital Solutions']);

        SiteSetting::updateOrCreate(
            ['site_id' => $site->id, 'group' => 'general', 'key' => 'site_title'],
            ['value' => 'Mitra Sejati Digital Solutions']
        );

        $this->removeLegacyDummyContent($site);
        $this->removeEmptyLegacyTypes($site);

        $type = $this->seedType($site);
        $this->seedServices($site, $type);

        $this->seedHome($site);
        $this->seedProdukPage($site);
        $this->seedProfilPage($site);

        $this->info('Konten MSDS siap: 1 tipe, 2 layanan, 3 halaman.');

        return self::SUCCESS;
    }

    /** Hapus 3 layanan dummy bawaan seeder hanya jika masih di tipe legacy. */
    private function removeLegacyDummyContent(Site $site): void
    {
        Service::where('site_id', $site->id)
            ->whereIn('slug', ['custom-web-app-saas', 'mobile-app-android-ios', 'enterprise-resource-planning'])
            ->whereHas('serviceType', fn ($q) => $q->whereIn('slug', ['web-mobile-development', 'erp-crm']))
            ->delete();
    }

    private function removeEmptyLegacyTypes(Site $site): void
    {
        ServiceType::where('site_id', $site->id)
            ->whereIn('slug', ['web-mobile-development', 'erp-crm'])
            ->whereDoesntHave('services')
            ->delete();
    }

    private function seedType(Site $site): ServiceType
    {
        return ServiceType::updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'solusi-digital'],
            [
                'name' => 'Solusi Digital',
                'description' => 'Produk dan layanan digital untuk operasional bisnis: POS, landing page, dan sistem pendukungnya.',
                'icon' => 'layers',
                'order' => 0,
            ]
        );
    }

    private function seedServices(Site $site, ServiceType $type): void
    {
        $posImages = array_values(array_filter(array_map(
            fn (string $file) => $this->copyAsset($file),
            ['kasir.png', 'dashboard.png', 'kas-bank.png', 'neraca.png']
        )));

        Service::updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'mitra-pos'],
            [
                'service_type_id' => $type->id,
                'name' => 'Mitra POS',
                'short_desc' => 'Kasir cepat, stok akurat, laporan realtime — satu sistem untuk ritel & F&B yang tumbuh bersama bisnis Anda.',
                'body' => "Mitra POS menyatukan kasir, inventori, pembelian, dan laporan keuangan dalam satu aplikasi yang ringan dipakai siapa saja di toko.\n"
                    . "Mulai Rp 40.000/bulan untuk lisensi pokok: transaksi kasir, scan barcode, cetak struk, dan katalog produk realtime sudah termasuk.\n"
                    . "Pilih paket siap pakai: Ritel Modern, Kafe & Kuliner, Multi-Store & Cabang, atau Ultimate (11 modul lengkap). Semua tersedia skema tahunan dengan hemat 2 bulan.",
                'features' => [
                    'Transaksi cepat: scan barcode, bayar, cetak struk',
                    'Stok akurat realtime dan margin tiap produk',
                    'Laporan penjualan, laba, dan valuasi stok',
                    '11 modul modular: akuntansi, hutang-piutang, member, BOM, multi-cabang',
                    'Cloud aman dengan backup harian otomatis',
                ],
                'price' => 40000,
                'price_note' => '/bulan (mulai dari)',
                'thumbnail_path' => $posImages[0] ?? null,
                'images' => $posImages ?: null,
                'is_featured' => true,
                'is_active' => true,
                'order' => 0,
            ]
        );

        Service::updateOrCreate(
            ['site_id' => $site->id, 'slug' => 'landing-page'],
            [
                'service_type_id' => $type->id,
                'name' => 'Landing Page',
                'short_desc' => 'Landing page profesional untuk profil bisnis, kampanye, dan katalog produk.',
                'body' => "Landing page dirancang untuk memperkenalkan bisnis, mempromosikan layanan, dan menangkap leads.\n"
                    . "Lingkup menyesuaikan kebutuhan: desain custom, responsif, SEO dasar, dan integrasi konten.\n"
                    . "Hubungi admin untuk penawaran dan estimasi pengerjaan.",
                'features' => [
                    'Desain custom sesuai identitas brand',
                    'Responsif di mobile dan desktop',
                    'SEO dasar dan performa halaman',
                    'Integrasi konten dan formulir kontak',
                ],
                'price' => null,
                'price_note' => null,
                'thumbnail_path' => null,
                'images' => null,
                'is_featured' => false,
                'is_active' => true,
                'order' => 1,
            ]
        );
    }

    private function seedHome(Site $site): void
    {
        $page = Page::firstOrCreate(
            ['site_id' => $site->id, 'slug' => 'home'],
            [
                'title' => 'Beranda',
                'meta_title' => 'Mitra Sejati Digital Solutions',
                'meta_desc' => 'Mitra POS dan layanan digital untuk bisnis ritel & F&B.',
                'is_active' => true,
            ]
        );

        $heroImage = $this->copyAsset('hero-tech.jpg', 'banners/teknologi-hero.jpg');
        $aboutImage = $this->copyAsset('about-team.jpg', 'banners/teknologi-about.jpg');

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

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'featured'],
            [
                'title' => 'Produk & Solusi',
                'subtitle' => 'Pilih yang paling sesuai dengan tahap bisnis Anda.',
                'payload' => ['badge' => 'Produk Unggulan'],
                'order' => 3,
                'is_active' => true,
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
                'meta_desc' => 'Mitra POS dan Landing Page untuk kebutuhan digital bisnis Anda.',
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'hero'],
            [
                'title' => 'Produk & Solusi Digital',
                'subtitle' => 'Mitra Sejati Digital Solutions',
                'body' => 'Pilih solusi yang paling sesuai dengan tahap bisnis Anda. Setiap produk bisa dikonsultasikan sebelum implementasi.',
                'order' => 0,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'cta'],
            [
                'title' => 'Butuh bantuan memilih?',
                'body' => 'Ceritakan kebutuhan bisnis Anda, kami bantu petakan solusi dan estimasi biayanya.',
                'payload' => [
                    'button_label' => 'Konsultasi via WhatsApp',
                    'button_url' => 'https://wa.me/6281234567803',
                ],
                'order' => 1,
                'is_active' => true,
            ]
        );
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

        $image = $this->copyAsset('about-team.jpg', 'banners/teknologi-profil.jpg');

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'hero'],
            [
                'title' => 'Teknologi yang Lahir dari Operasional Nyata',
                'subtitle' => 'Tentang Mitra Sejati Digital Solutions',
                'body' => 'Kami membangun perangkat digital yang dipakai bisnis setiap hari — dari kasir dan inventori sampai aplikasi custom.',
                'payload' => [
                    'badge' => 'Tentang Kami',
                    'image_path' => $image,
                    'image_label' => 'Tim Mitra Sejati Digital Solutions',
                ],
                'order' => 0,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'sejarah'],
            [
                'title' => 'Dari Kebutuhan Sendiri ke Solusi Bersama',
                'body' => "Mitra Sejati Digital Solutions tumbuh dari kebutuhan operasional unit bisnis Mitra Sejati: mencatat transaksi, mengontrol stok, dan membaca laporan tanpa menambah kerumitan.\n"
                    . "Dari pengalaman itu kami membangun Mitra POS — sistem yang lahir dari lapangan, bukan dari teori. Pendekatan yang sama kami pakai untuk membangun landing page dan aplikasi bisnis: praktis, cepat dipakai, dan mudah dirawat.",
                'order' => 1,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'visi-misi'],
            [
                'title' => 'Visi & Misi',
                'payload' => [
                    'visi' => 'Menjadi mitra teknologi yang membantu bisnis lokal tumbuh melalui sistem yang sederhana, andal, dan terjangkau.',
                    'misi' => [
                        ['title' => 'Solusi dari Masalah Nyata', 'desc' => 'Membangun produk berdasarkan kebutuhan operasional sehari-hari, bukan fitur yang tidak terpakai.'],
                        ['title' => 'Teknologi yang Mudah Dipakai', 'desc' => 'Mendesain alur kerja yang cepat dipelajari agar tim di lapangan tidak butuh pelatihan panjang.'],
                        ['title' => 'Tumbuh Bersama Klien', 'desc' => 'Mendampingi implementasi dan pengembangan lanjutan sesuai pertumbuhan bisnis.'],
                    ],
                ],
                'order' => 2,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $page->id, 'key' => 'values'],
            [
                'title' => 'Nilai yang Kami Pegang',
                'payload' => [
                    'badge' => 'Cara Kami Bekerja',
                    'items' => [
                        ['title' => 'Jujur dengan Batasan', 'description' => 'Kami sampaikan apa yang bisa dan belum bisa dikerjakan, termasuk estimasi dan risikonya.'],
                        ['title' => 'Sederhana Itu Mahal', 'description' => 'Solusi yang dipakai harus mudah, bukan sekadar banyak fitur.'],
                        ['title' => 'Dipelihara, Bukan Ditinggal', 'description' => 'Sistem yang baik perlu perawatan; kami menyiapkan jalur pembaruan sejak awal.'],
                        ['title' => 'Dampak ke Operasional', 'description' => 'Keberhasilan diukur dari pekerjaan yang lebih cepat dan keputusan yang lebih baik.'],
                    ],
                ],
                'order' => 3,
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
