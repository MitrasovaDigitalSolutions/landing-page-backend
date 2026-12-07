# Rencana Konten — Mitra Sejati Digital Solutions (tenant `teknologi`)

Status: **draft untuk direview**. Belum ada perubahan database/deploy dari dokumen ini.

Prinsip:

- Tidak mengarang angka, sejarah, alamat, atau klaim yang belum ada sumbernya.
- Semua yang perlu input ditandai **[PERLU DATA]**.
- Struktur mengikuti model CMS: `pages` → `page_sections` (key + payload), produk dari `service_types` → `services`.

---

## 1. Fakta yang sudah terverifikasi

| Item | Nilai | Sumber |
|---|---|---|
| Nama brand | Mitra Sejati Digital Solutions | PDF pricing & domain |
| Domain | `msds.kspmitrasejatipersadasa.com` | DNS + live |
| Produk 1 | **Mitra POS** (POS & modular add-on) | `MitraPos-PricingGuide.pdf` |
| Produk 2 | **Landing Page** (belum ada pricing) | info dari owner |
| Aset produk | 4 screenshot: Kasir, Dashboard, Kas Bank, Neraca | folder `mitrapos_gambar` |
| Aset foto | Hero (tim kerja) & about (jabat tangan) — stok Pexels, lisensi bebas | sudah diunduh |
| Harga POS | Lisensi pokok Rp 40.000/bln atau Rp 400.000/thn; paket Rp 160rb/180rb/300rb/510rb per bulan; 11 modul Rp 30rb–100rb/bln; VPS Rp 50rb/100rb per bulan | PDF |

## 2. Yang belum ada / perlu data

- **[PERLU DATA]** Alamat kantor, nomor telepon, WhatsApp, email resmi. Settings sekarang masih dummy: "Cyber Park Tower Suite 808, Jakarta", `+62 812-3456-7803`, `hello@mitrasovatech.com`.
- **[PERLU DATA]** Sejarah perusahaan: tahun berdiri, siapa pendiri, milestone penting.
- **[PERLU DATA]** Badan hukum / legalitas (jika mau ditampilkan).
- **[PERLU DATA]** Visi & misi resmi (draft di bawah boleh dipakai/diedit).
- **[PERLU DATA]** Harga / paket Landing Page.
- **[PERLU DATA]** Foto asli tim/kantor (opsional; sekarang pakai stok).
- **[KONFIRMASI]** Apakah boleh menulis "bagian dari ekosistem Mitra Sejati".

---

## 3. Struktur halaman yang diusulkan (minimal)

| Halaman | Section (key) | Alasan |
|---|---|---|
| `home` | `hero`, `about`, `featured` | Perkenalan perusahaan + 2 produk unggulan |
| `produk` | `hero`, `cta` | Katalog dari services + ajakan konsultasi |
| `profil` | `hero`, `sejarah`, `visi-misi`, `values` | Profil perusahaan, tanpa halaman kosong |
| `kontak` | *belum dibuat* | Frontend punya route `/kontak`; data kontak diambil dari settings. Buat halaman hanya jika mau konten tambahan. |

Modul yang disarankan aktif: `services`, `contact`. Modul lain (`portfolios`, `news`, `careers`, `branches`, `business_units`) **dimatikan** sampai ada kontennya — supaya nav tidak menampilkan halaman kosong.

> Catatan: modul adalah flag global per tenant; mematikan berarti route terkait ikut `notFound`.

---

## 4. Konten per halaman (draft siap review)

### 4.1 Home — Hero

Pilihan judul (pilih satu):

1. **Solusi Digital untuk Bisnis yang Bertumbuh** *(rekomendasi)*
2. Dari Kasir Sampai Website, Satu Tim yang Bisa Diandalkan
3. Teknologi yang Membantu Bisnis Bekerja Lebih Baik

Draft dengan opsi 1:

- Subtitle: `Mitra Sejati Digital Solutions`
- Body: `Mitra POS, landing page, dan sistem pendukung operasional — dibangun untuk dipakai sehari-hari, bukan sekadar dipamerkan.`
- CTA utama: `Lihat Produk` → `/produk`
- CTA sekunder: `Konsultasi Gratis` → `https://wa.me/<nomor-final>` **[PERLU DATA nomor]**
- Gambar: `hero-tech.jpg` (stok)

### 4.2 Home — About

- Judul: `Dibangun oleh Praktisi, Dipakai Setiap Hari`
- Subtitle: `Tentang Mitra Sejati Digital Solutions`
- Body: `Kami bagian dari ekosistem Mitra Sejati. Pengalaman operasional grup kami ubah menjadi produk digital — dari POS sampai landing page — yang dirancang untuk masalah nyata di lapangan, bukan sekadar tampilan.`
- Tanpa statistik angka (menunggu data yang bisa dipertanggungjawabkan).
- Gambar: `about-team.jpg` (stok)

### 4.3 Home — Featured

- Judul: `Produk & Solusi`
- Subtitle: `Pilih yang paling sesuai dengan tahap bisnis Anda.`
- Badge: `Produk Unggulan`
- Isi kartu diambil otomatis dari services (`is_featured`).

---

### 4.4 Produk — Hero

- Judul: `Produk & Solusi Digital`
- Subtitle: `Mitra Sejati Digital Solutions`
- Body: `Pilih solusi yang paling sesuai dengan tahap bisnis Anda. Setiap produk bisa dikonsultasikan sebelum implementasi.`

### 4.5 Produk — CTA

- Judul: `Butuh bantuan memilih?`
- Body: `Ceritakan kebutuhan bisnis Anda, kami bantu petakan solusi dan estimasi biayanya.`
- Tombol: `Konsultasi via WhatsApp` → `https://wa.me/<nomor-final>` **[PERLU DATA]**

---

### 4.6 Profil — Hero

- Judul: `Teknologi yang Lahir dari Operasional Nyata`
- Subtitle: `Tentang Mitra Sejati Digital Solutions`
- Body: `Kami membangun perangkat digital yang dipakai bisnis setiap hari — dari kasir dan inventori sampai aplikasi custom.`
- Badge: `Tentang Kami`
- Gambar: `about-team.jpg` (stok) atau foto kantor asli **[PERLU DATA jika ada]**

### 4.7 Profil — Sejarah **[PERLU DATA]**

Draft sementara (harus diverifikasi/diganti dengan fakta):

> Mitra Sejati Digital Solutions tumbuh dari kebutuhan operasional Mitra Sejati: mencatat transaksi, mengontrol stok, dan membaca laporan tanpa menambah kerumitan.
>
> Dari pengalaman itu kami membangun Mitra POS — sistem yang lahir dari lapangan, bukan dari teori. Pendekatan yang sama kami pakai untuk membangun landing page dan aplikasi bisnis: praktis, cepat dipakai, dan mudah dirawat.

### 4.8 Profil — Visi & Misi (draft)

Visi:
> Menjadi mitra teknologi yang membantu bisnis lokal tumbuh melalui sistem yang sederhana, andal, dan terjangkau.

Misi:
1. **Solusi dari Masalah Nyata** — Membangun produk berdasarkan kebutuhan operasional sehari-hari, bukan fitur yang tidak terpakai.
2. **Teknologi yang Mudah Dipakai** — Mendesain alur kerja yang cepat dipelajari agar tim di lapangan tidak butuh pelatihan panjang.
3. **Tumbuh Bersama Klien** — Mendampingi implementasi dan pengembangan lanjutan sesuai pertumbuhan bisnis.

### 4.9 Profil — Values (draft)

Badge: `Cara Kami Bekerja`

1. **Jujur dengan Batasan** — Kami sampaikan apa yang bisa dan belum bisa dikerjakan, termasuk estimasi dan risikonya.
2. **Sederhana Itu Mahal** — Solusi yang dipakai harus mudah, bukan sekadar banyak fitur.
3. **Dipelihara, Bukan Ditinggal** — Sistem yang baik perlu perawatan; kami menyiapkan jalur pembaruan sejak awal.
4. **Dampak ke Operasional** — Keberhasilan diukur dari pekerjaan yang lebih cepat dan keputusan yang lebih baik.

---

## 5. Produk

### Tipe: `Solusi Digital`
Deskripsi: `Produk dan layanan digital untuk operasional bisnis: POS, landing page, dan sistem pendukungnya.`

### 5.1 Mitra POS

- Harga: `40000`, note: `/bulan (mulai dari)`
- Featured: ya
- Ringkasan: `Kasir cepat, stok akurat, laporan realtime — satu sistem untuk ritel & F&B yang tumbuh bersama bisnis Anda.`
- Body:
  > Mitra POS menyatukan kasir, inventori, pembelian, dan laporan keuangan dalam satu aplikasi yang ringan dipakai siapa saja di toko.
  >
  > Mulai Rp 40.000/bulan untuk lisensi pokok: transaksi kasir, scan barcode, cetak struk, dan katalog produk realtime sudah termasuk.
  >
  > Pilih paket siap pakai: Ritel Modern, Kafe & Kuliner, Multi-Store & Cabang, atau Ultimate (11 modul lengkap). Semua tersedia skema tahunan dengan hemat 2 bulan.
- Fitur:
  - Transaksi cepat: scan barcode, bayar, cetak struk
  - Stok akurat realtime dan margin tiap produk
  - Laporan penjualan, laba, dan valuasi stok
  - 11 modul modular: akuntansi, hutang-piutang, member, BOM, multi-cabang
  - Cloud aman dengan backup harian otomatis
- Galeri: 4 screenshot POS (Kasir, Dashboard, Kas Bank, Neraca)

### 5.2 Landing Page **[PERLU DATA harga]**

- Harga: kosong sementara
- Ringkasan: `Landing page profesional untuk profil bisnis, kampanye, dan katalog produk.`
- Body:
  > Landing page dirancang untuk memperkenalkan bisnis, mempromosikan layanan, dan menangkap leads.
  >
  > Lingkup menyesuaikan kebutuhan: desain custom, responsif, SEO dasar, dan integrasi konten.
  >
  > Hubungi admin untuk penawaran dan estimasi pengerjaan.
- Fitur:
  - Desain custom sesuai identitas brand
  - Responsif di mobile dan desktop
  - SEO dasar dan performa halaman
  - Integrasi konten dan formulir kontak

> Catatan: 11 modul & paket POS **tidak** dijadikan 11 produk terpisah; cukup dijelaskan di body/fitur Mitra POS sesuai permintaan "POS = 1 produk".

---

## 6. Aset gambar

| File | Penggunaan | Lisensi |
|---|---|---|
| `kasir.png` | cover Mitra POS + galeri | screenshot internal |
| `dashboard.png` | galeri | screenshot internal |
| `kas-bank.png` | galeri | screenshot internal |
| `neraca.png` | galeri | screenshot internal |
| `hero-tech.jpg` | hero home | Pexels (bebas pakai) |
| `about-team.jpg` | about home + hero profil | Pexels (bebas pakai) |

---

## 7. Settings

- `general.site_title`: `Mitra Sejati Digital Solutions` **atau** `Mitrasova Digital Solutions`? **[KONFIRMASI]**
- `services.layout`: `accordion` (detail) atau `carousel`/`grid` (kartu produk)? **[KONFIRMASI]** — untuk 2 produk dengan gambar, `carousel`/`grid` lebih pas.
- `modules.is_active`: `{services:true, contact:true}`; sisanya false.
- Kontak & sosial: isi setelah data asli tersedia.
- `legal.copyright`: `© 2026 Mitra Sejati Digital Solutions`.
- SEO: biarkan default sampai domain final.

---

## 8. Yang saya butuhkan darimu

1. Nomor WhatsApp, telepon, email, alamat resmi.
2. Sejarah + tahun berdiri (atau izin pakai draft di atas).
3. Harga/paket Landing Page (atau tetap "hubungi admin").
4. Pilihan judul hero (1/2/3) dan konfirmasi "bagian dari ekosistem Mitra Sejati".
5. Nama brand final: "Mitra Sejati Digital Solutions" atau "Mitrasova Digital Solutions".
6. Layout produk: accordion, carousel, atau grid.

Setelah itu baru saya tulis ke database + deploy, dan tidak ada perubahan lain di luar daftar ini.

---

## 9. Catatan state saat ini

- **Prod** masih versi lama: hero POS, about dengan statistik "6 unit bisnis", profil/produk versi sebelumnya.
- **Lokal** sudah ada draft terbaru (hero company-level, about tanpa angka) tapi belum di-commit/deploy.
- Rollback tersedia: `php artisan cms:rollback-teknologi-seed` (scoped ke tenant `teknologi`).
