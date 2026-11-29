# Wireframe Seluruh Halaman (Desktop, Tablet & Mobile)

Dokumen ini menyajikan kerangka tata letak struktural (*wireframe*) beserta hierarki heading SEO (`H1`–`H6`) untuk seluruh 9 halaman inti plus tampilan detail artikel dan detail produk.

### Standar Acuan Responsif Wireframe
- **Header:** Desktop `72px` (`>= 1024px`, acuan `1440px`) · Mobile `60px` (`< 768px`, acuan `390px`).
- **Breakpoints:** Mobile `< 768px` · Tablet `768–1023px` · Desktop `>= 1024px`.
- **Target Sentuh Minimum:** Desktop `44 × 44px` · Mobile `48 × 48px` · **Spacing Base:** `4px`.

---

## 1. Homepage (`/`)

### Desktop (`1440px`)
```text
+-------------------------------------------------------------------------+
| [ArchonDigital]    Services  Portfolio  Pricing  Articles  Products | [Portal] [Mulai Brief] |
+-------------------------------------------------------------------------+
| DARK HERO (#0B1726)                                                     |
| [H1] Website & Sistem Web Terstruktur untuk Bisnis dan UMKM  | [Visual  |
| Subteks: layanan web, server, dan otomasi tanpa klaim semu   |  16:9]   |
| [CTA: Konsultasi Proyek]  [Lihat Layanan]                    |          |
+-------------------------------------------------------------------------+
| LIGHT (#FFFFFF) — [H2] Layanan Teknologi Utama (7 Layanan)              |
| [01 Website UMKM] [02 Company Profile] [03 E-Commerce]                  |
| [04 Sistem Web Custom] [05 SEO] [06 VPS/Server] [07 Digital Automation] |
+-------------------------------------------------------------------------+
| SURFACE (#F3F6FA) — [H2] Alur Kerja ArchonDigital (4/5 Langkah)         |
| [01 Brief] ----> [02 Desain] ----> [03 Build] ----> [04 Launch]         |
+-------------------------------------------------------------------------+
| LIGHT (#FFFFFF) — [H2] Showcase Demo & Proyek Internal                  |
| Filter: [Semua] [Demo] [Concept]                                        |
| [Card Demo 1 (4:3)]      [Card Demo 2 (4:3)]      [Card Concept 3 (4:3)]|
+-------------------------------------------------------------------------+
| DARK (#10243B) — [H2] Pendekatan Teknis ArchonDigital                   |
| 2x2 Grid: Arsitektur Bersih | Performa & SEO | Keamanan | Transparansi  |
+-------------------------------------------------------------------------+
| SURFACE (#F3F6FA) — [H2] Produk Digital Siap Pakai (Preview Katalog)    |
| [Produk Card 1]          [Produk Card 2]          [Produk Card 3]       |
+-------------------------------------------------------------------------+
| LIGHT (#FFFFFF) — [H2] Artikel Terbaru + [H2] FAQ                       |
| [Artikel 1] [Artikel 2] [Artikel 3]  |  Accordion Pertanyaan Umum       |
+-------------------------------------------------------------------------+
| DARK CTA (#0B1726) — [H2] Siap Memulai Proyek Website Anda?             |
| [CTA: Isi Client Brief]  [Konsultasi WhatsApp]                          |
+-------------------------------------------------------------------------+
| FOOTER (#0B1726) — 4 Kolom + Copyright                                  |
+-------------------------------------------------------------------------+
```
- **Tablet (`768px`):** Hero stack 2 baris (teks penuh lalu visual), grid layanan/showcase menjadi 2 kolom, alur kerja 2x2.
- **Mobile (`390px`):** Seluruh grid stack 1 kolom, CTA berurutan vertikal `width: 100%`, padding tepi `16px`.

---

## 2. Services (`/services/`)
- **Desktop:** Breadcrumb (`Beranda / Services`) → Page Header (`H1`: Layanan Pengembangan Website & Solusi Teknologi) → Anchor Quick-Jump 7 Layanan → 7 Seksi/Blok Layanan (Detail ruang lingkup, manfaat operasional, estimasi waktu kerja) → Proses Pengerjaan (4 langkah) → FAQ Layanan → CTA Konsultasi.
- **Tablet:** Grid manfaat 2 kolom.
- **Mobile:** Quick-jump menjadi horizontal scroll bar tanpa wrap; setiap layanan menjadi blok ringkas stack vertikal.

---

## 3. Portfolio (`/portfolio/` & Detail)
- **Desktop:** Breadcrumb → `H1` Portfolio & Eksplorasi Demo → Keterangan transparan (pembeda label **Demo**, **Concept**, dan proyek klien di masa mendatang) → Bar Filter Kategori (`Semua`, `Website UMKM`, `Company Profile`, `E-Commerce`, `Sistem Custom`, `Infrastruktur`) → Grid 3 kolom Project Card (`4:3` screenshot, label status, judul `H3`, ringkasan, tech stack).
- **Detail Proyek:** Breadcrumb → Label (`Demo` / `Concept`) + `H1` Judul → Screenshot besar `16:9` → 2 kolom (Kiri: Masalah & Solusi Arsitektur | Kanan: Ringkasan Tech Stack, Kategori, & CTA `Ajukan Proyek Serupa`).
- **Tablet/Mobile:** Grid 2 kolom (tablet) → 1 kolom (mobile); filter memakai horizontal chip/tab scrollable atau dropdown.

---

## 4. Pricing (`/pricing/`)
- **Desktop:** Breadcrumb → `H1` Paket Layanan & Estimasi Biaya → Banner Info Transparan (`Nilai di bawah merupakan estimasi awal dan dapat berubah sesuai ruang lingkup`) → 3–4 Kolom Paket Card (Nama paket, target pengguna, range estimasi placeholder, ruang lingkup, tombol `Konsultasi Paket`) → Tabel Perbandingan Fitur (`tabular-nums`) → Seksi Biaya Tambahan (Domain, VPS, Integrasi API) → FAQ Harga → CTA Konsultasi.
- **Tablet:** 2 kolom paket; tabel perbandingan horizontal-scroll.
- **Mobile:** 1 kolom paket; tabel perbandingan dilengkapi indikator scroll atau tab switch antar paket.

---

## 5. Articles (`/articles/` & Detail Artikel)
- **Desktop (Listing):** Breadcrumb → `H1` Artikel & Catatan Teknis → Search Bar + Filter Kategori (`Semua`, `WordPress`, `Server & VPS`, `SEO Teknis`, `Otomasi`) → Featured Article (2 kolom: Gambar `4:3` kiri, ringkasan kanan) → Grid 3 kolom Article Card (`4:3`, metadata teks polos, `H3`, kutipan) → Pagination numerik.
- **Desktop (Detail Artikel — Mendukung Migrasi `blog.archondigital.web.id`):**
  - Breadcrumb (`Beranda / Articles / Kategori / Judul`)
  - `H1` Judul Artikel + Metadata (`Penulis · Tanggal · Estimasi Baca`)
  - Featured Image `16:9`
  - Layout 2 kolom asymmetric: Kiri (`740px` konten prose H2–H4, code block, callout) | Kanan (`280px` sticky Table of Contents + CTA kontekstual ke layanan terkait)
  - Bawah konten: Related Articles (3 card).
- **Tablet/Mobile:** TOC ditempatkan di atas isi artikel dalam bentuk accordion tertutup default (`Daftar Isi`).

---

## 6. Products (`/products/` & Detail Produk)
- **Desktop (Katalog — Siap WooCommerce):** Breadcrumb → `H1` Produk Digital ArchonDigital → Toolbar Search + Filter Kategori (`Semua`, `Template WordPress`, `Plugin Utilitas`, `Skrip Otomasi`, `Panduan Teknis`) + Urutkan → Grid 3 kolom Product Card (`4:3`, kategori teks, judul `H3`, tipe lisensi, harga acuan, tombol `Lihat Produk`) → Pagination.
- **Desktop (Detail Produk):** Breadcrumb → 2 kolom (Kiri: Galeri Preview `4:3` | Kanan: Judul `H1`, harga acuan, deskripsi ringkas, pemilih tipe lisensi radio/select, tombol `Beli Produk`, poin kompatibilitas) → Tab Detail (`Deskripsi`, `Lisensi & Pembaruan`, `Persyaratan Teknis`).
- **Tablet/Mobile:** Galeri dan panel pembelian stack 1 kolom; tombol `Beli Produk` lebar penuh di mobile.

---

## 7. Client Brief (`/client-brief/`)
- **Desktop:** Breadcrumb → `H1` Mulai Client Brief → Penjelasan singkat tujuan formulir (estimasi waktu pengisian 3–5 menit) → Container prose `740px` berisi:
  - Step Indicator (`1. Kontak & Layanan` · `2. Detail & Anggaran` · `3. Referensi & Kirim`)
  - Step 1: Nama, Email, Nomor WhatsApp, Nama Bisnis, Pilih Jenis Layanan (7 pilihan).
  - Step 2: Ringkasan Tujuan Proyek, Fitur Utama yang Dibutuhkan, Kisaran Anggaran (pilihan range), Target Waktu Rilis.
  - Step 3: Tautan Referensi Website (opsional), Catatan Tambahan, Checkbox Persetujuan Pengiriman → Tombol `Kirim Client Brief`.
- **Tablet/Mobile:** Lebar penuh `100%`, field 1 kolom dengan jarak `16px`, tombol navigasi langkah tinggi minimum `48px` di mobile (`44px` di tablet/desktop).

---

## 8. Client Dashboard (`/client-portal/`)
- **Desktop (`1440px`):**
  - Sidebar Kiri (`256px`, `#FFFFFF` / border kanan `#D8E2EE`): Logo `ArchonDigital` + Menu (`Ringkasan`, `Pesanan Saya`, `Status Proyek`, `Invoice & Pembayaran`, `Pesan`, `Notifikasi`, `Profil & Akun`).
  - Top Bar Workspace (`64px`): Breadcrumb halaman dashboard + indikator user & tautan `Kembali ke Situs`.
  - Konten Utama (`#F3F6FA`):
    - Baris 1: 3–4 Kartu Ringkasan Fungsional (`Pesanan Aktif`, `Proyek Berjalan`, `Invoice Menunggu`, `Pesan Belum Dibaca`).
    - Baris 2: Split 2 kolom (Kiri: Daftar Proyek & Progres Tahapan | Kanan: Notifikasi Terbaru & Tagihan Terdekat).
    - Tampilan Sub-Menu masing-masing (Tabel Pesanan, Timeline Proyek, Daftar Invoice dengan status `Lunas`/`Menunggu`, Panel Chat Admin, Form Profil).
- **Tablet (`768px`):** Sidebar menjadi slide-over drawer; grid ringkasan 2x2.
- **Mobile (`390px`):** Top bar dashboard ringkas + tombol drawer menu dashboard; kartu ringkasan stack 1 kolom; tabel berubah menjadi card-list vertikal agar tidak terpotong ke samping.

---

## 9. Contact (`/contact/`)
- **Desktop:** Breadcrumb → `H1` Hubungi ArchonDigital → Split 2 kolom:
  - Kiri (5 kolom): Informasi Kontak (Email resmi, domain `archondigital.web.id`, CTA langsung WhatsApp dengan tombol jelas, Jam Operasional placeholder terlabel jelas, catatan respons).
  - Kanan (7 kolom): Formulir Konsultasi Ringkas (Nama, Email/WhatsApp, Topik Layanan, Pesan, tombol `Kirim Pesan Konsultasi`).
  - Bawah: FAQ Kontak (3–4 pertanyaan singkat).
- **Tablet/Mobile:** Stack 1 kolom (formulir konsultasi di atas atau di bawah blok WhatsApp langsung agar mudah dijangkau).
