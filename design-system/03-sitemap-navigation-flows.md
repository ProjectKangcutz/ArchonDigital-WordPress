# Sitemap, Struktur Navigasi, dan User Flow Utama

---

## 1. Sitemap Website ArchonDigital

```text
archondigital.web.id/
├── /                       (Homepage — Landing & Orientasi Utama)
├── /services/              (Services — 7 Kategori Layanan Teknis)
├── /portfolio/             (Portfolio — Showcase Demo, Concept & Proyek)
│   └── /portfolio/{slug}/  (Detail Showcase / Proyek)
├── /pricing/               (Pricing — Paket, Ruang Lingkup & FAQ Harga)
├── /articles/              (Articles — Katalog & Migrasi blog.archondigital.web.id)
│   └── /articles/{slug}/   (Detail Artikel + TOC + Related Articles)
├── /products/              (Products — Katalog Produk Digital Siap WooCommerce)
│   └── /products/{slug}/   (Detail Produk + Lisensi + CTA Pembelian)
├── /client-brief/          (Client Brief — Formulir Kebutuhan Proyek Terpandu)
├── /client-portal/         (Client Dashboard — Ringkasan, Pesanan, Proyek, Invoice, Pesan, Profil)
└── /contact/               (Contact — Konsultasi, Formulir & CTA WhatsApp)
```

---

## 2. Struktur Navigasi per Perangkat

### Desktop (`>= 1024px`)
- **Top Bar Zona Kiri:** `ArchonDigital` (tautan ke `/`)
- **Top Bar Zona Tengah:** `Services` · `Portfolio` · `Pricing` · `Articles` · `Products`
- **Top Bar Zona Kanan:** `Portal` (tautan teks ke `/client-portal/`) + Tombol Primary `Mulai Brief` (tautan ke `/client-brief/`)
- **Footer:** Mengelompokkan seluruh halaman termasuk `Contact`, kategori layanan, FAQ, dan tautan arsip artikel.

### Tablet (`768–1023px`)
- **Top Bar:** `ArchonDigital` di kiri, tombol `Mulai Brief` (`min-height: 44px`) + tombol menu `Menu` (`44 × 44px`) di kanan. Drawer tablet menampilkan seluruh 9 rute utama.

### Mobile (`< 768px`, acuan `390px`)
- **Top Bar (`60px`):** `ArchonDigital` di kiri + tombol hamburger `48 × 48px` di kanan.
- **Mobile Drawer:** Daftar tautan vertikal tinggi minimum `48px` per item (`Services`, `Portfolio`, `Pricing`, `Articles`, `Products`, `Contact`, `Client Portal`) + CTA penuh `Mulai Client Brief` (`min-height: 48px`) di bawah daftar.

---

## 3. Empat User Flow Utama

### Flow 1 — Eksplorasi Layanan hingga Konsultasi (Calon Klien UMKM/Bisnis)
1. Pengguna mendarat di **Homepage (`/`)** → membaca Hero value proposition (*Website & Solusi Teknologi untuk Bisnis & UMKM*).
2. Menjelajahi ringkasan layanan → klik `Lihat Detail Layanan` menuju **Services (`/services/`)** atau langsung melihat estimasi di **Pricing (`/pricing/`)**.
3. Memilih **Konsultasi Cepat** → masuk ke **Contact (`/contact/`)** untuk mengirim form konsultasi atau menghubungi via CTA WhatsApp.

### Flow 2 — Evaluasi Showcase Demo hingga Mengisi Client Brief
1. Pengguna membuka **Portfolio (`/portfolio/`)** dari navigasi utama atau bagian Showcase di Homepage.
2. Menyaring kategori (`Semua`, `Website UMKM`, `Sistem Web`, `Infrastruktur`) → membuka detail proyek berlabel **Demo** / **Concept**.
3. Melihat arsitektur & teknologi yang dipakai → klik CTA kontekstual `Buat Proyek Serupa` → diarahkan ke **Client Brief (`/client-brief/`)**.
4. Mengisi 3 bagian brief singkat → submit → menerima konfirmasi & opsi lanjut ke **Client Portal**.

### Flow 3 — Membaca Artikel Teknis hingga Membeli Produk Digital
1. Pengguna menemukan artikel dari pencarian atau arsip hasil migrasi `blog.archondigital.web.id` di **Articles (`/articles/`)**.
2. Membaca **Detail Artikel** dengan Table of Contents yang nyaman → klik CTA kontekstual produk/layanan terkait atau membuka **Products (`/products/`)**.
3. Menyaring katalog produk digital → membuka **Detail Produk** → meninjau spesifikasi lisensi → klik `Beli Produk` (alur checkout siap WooCommerce pada Tahap 3+).

### Flow 4 — Pengelolaan Proyek di Client Dashboard
1. Klien masuk melalui tautan `Portal` di header/footer → diarahkan ke **Client Dashboard (`/client-portal/`)**.
2. Melihat **Ringkasan Akun** (pesanan aktif, proyek berjalan, tagihan menunggu) di layar utama.
3. Berpindah via sidebar desktop (atau menu drawer mobile) ke **Status Proyek**, **Invoice & Pembayaran**, **Pesan Admin**, **Notifikasi**, atau **Profil & Pengaturan**.
