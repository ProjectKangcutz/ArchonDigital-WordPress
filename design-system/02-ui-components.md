# Dokumentasi Komponen UI ArchonDigital

Dokumen ini menjabarkan anatomi, varian, aturan responsif, dan standar konsistensi untuk seluruh komponen yang dipakai di website publik maupun Client Dashboard.

---

## 1. Site Header & Mobile Drawer
- **Anatomi Desktop (`>= 1024px`):** Container `max-width: 1280px`, tinggi `72px`, 3 zona sejajar (`ArchonDigital` wordmark | 5 link navigasi: `Services`, `Portfolio`, `Pricing`, `Articles`, `Products` | `Portal` + tombol CTA `Mulai Brief` dengan tinggi minimum `44px`).
- **Anatomi Mobile (`< 768px`, acuan `390px`) & Tablet (`768–1023px`):** Tinggi header `60px` di mobile, wordmark di kiri + tombol menu minimum `48 × 48px` di mobile (`44 × 44px` di tablet) di kanan. Drawer membuka panel navigasi vertikal (item $\ge 48px$) + CTA penuh.
- **Aturan:** Tautan wajib 1 baris (`whitespace-nowrap`), tidak ada sub-tag di samping logo.

## 2. Hero Section
- **Varian 1 — Homepage Cinematic Dark Hero (`#0B1726`):** Split asymmetric 12-kolom (7 kolom teks value proposition H1 + subteks + 1 Primary Cyan CTA + 1 Secondary Outline link | 5 kolom visual studio/arsitektur `16:9` dengan border tipis `#1E3552`).
- **Varian 2 — Interior Page Header (`#F3F6FA`):** Breadcrumb di atas, H1 Manrope `clamp(2rem, 3.2vw, 2.75rem)`, deskripsi singkat maksimal 2 baris, tanpa banner gambar penuh agar pengguna langsung mengakses konten.

## 3. Service Cards & Bento Architecture
- **Daftar Layanan Inti (7 Kategori):**
  1. Website UMKM & Landing Page
  2. Company Profile
  3. Website E-Commerce
  4. Sistem Web Custom
  5. SEO Optimization
  6. VPS & Server Management
  7. Digital Automation
- **Aturan Tampilan:** Gunakan nomor editorial bersih (`01`–`07`), judul layanan (`H3`), deskripsi manfaat konkret 2 kalimat, dan daftar ringkup 3 poin. Hindari grid 3 kolom identik yang monoton; pakai kombinasi highlight `col-span-2` untuk layanan utama atau daftar terstruktur dengan pembatas hairline `1px`.

## 4. Workflow Stepper (Alur Kerja ArchonDigital)
- **Struktur:** 4 atau 5 langkah horizontal di desktop (`01. Konsultasi & Brief` → `02. Arsitektur & Desain` → `03. Pengembangan` → `04. Pengujian & Optimasi` → `05. Serah Terima`), berubah menjadi daftar vertikal bernomor rapi pada tablet/mobile.

## 5. Portfolio / Showcase Card
- **Anatomi:**
  - Thumbnail `4:3` (memakai `object-cover`, border bawah `1px`).
  - Label eksplisit di sudut atas area teks: `Demo` atau `Concept` (dan `Klien` hanya bila proyek klien nyata sudah tersedia di masa depan).
  - Judul proyek (`H3`), ringkasan teknis 2 baris, daftar tech stack sebagai teks berpemisah `·` (contoh: `WordPress · Block Theme · MySQL`), dan aksi `Lihat Detail`.
- **Aturan Kejujuran:** Dilarang mencantumkan nama klien fiktif atau metrik hasil rekaan.

## 6. Pricing Package Card & Comparison Matrix
- **Anatomi:** Nama paket (berdasarkan kebutuhan bisnis, mis. `Paket Landing Page UMKM`, `Company Profile Bisnis`, `E-Commerce & Sistem Custom`), label penanda **`Estimasi Awal — Nilai Belum Final`**, daftar ruang lingkup nyata, catatan biaya tambahan transparan (domain, VPS/hosting tahunan, integrasi khusus), serta CTA `Konsultasi Paket`.
- **Comparison Matrix:** Tabel rapi dengan angka/nilai spesifik (`tabular-nums`), kolom tetap terbaca di mobile melalui horizontal scroll terarah atau switch tab paket.

## 7. Article Card & Reading Layout
- **Article Card:** Thumbnail `4:3`, metadata tanpa kapsul (`Kategori · Tanggal · Estimasi Baca`), judul `H3` maks 2 baris, kutipan singkat, tautan `Baca Artikel`.
- **Article Detail:** Lebar baca optimal `740px`, Breadcrumb, H1, metadata penulis/tanggal, Featured Image `16:9`, Table of Contents (sidebar kanan sticky di desktop, collapsible box di atas konten pada mobile), tipografi Inter `17px` / `1.7` line-height, dan seksi `Artikel Terkait` di bawah.

## 8. Product Card & WooCommerce-Ready Detail
- **Product Card:** Thumbnail `4:3`, kategori produk digital (teks biasa), judul `H3`, ringkasan fungsi & tipe lisensi (`Single Site` / `Multi Site`), harga placeholder bertanda `Harga Acuan`, dan tombol `Lihat Produk`.
- **Detail Produk:** Galeri kiri + ringkasan lisensi & CTA pembelian kanan (mengikuti struktur grid standar WooCommerce single product: galeri, judul, harga, ringkasan, pilihan lisensi, tombol `Beli Produk`, tab deskripsi/changelog/persyaratan).

## 9. Client Brief Stepper Form
- **Struktur 3 Langkah Ringkas (atau 3 Kelompok Bagian Terpandu):**
  - Bagian 1: Data Kontak & Jenis Layanan.
  - Bagian 2: Kebutuhan Proyek, Target Waktu & Kisaran Anggaran.
  - Bagian 3: Referensi Website & Persetujuan Pengiriman.
- **Aturan:** Progress indicator sederhana di atas form, semua field memiliki `<label>` eksplisit dan helper text, tombol submit satu di akhir dengan status validasi jelas.

## 10. Client Dashboard Components
- **Layout Workspace:** Sidebar tetap `256px` di desktop (collapsible drawer di tablet/mobile) + Top Bar berisi Breadcrumb & menu akun + Area Konten utama (`#F3F6FA` canvas dengan panel `#FFFFFF` border `1px solid #D8E2EE`).
- **Komponen Inti Dashboard:**
  - *Account Summary Header:* Nama akun, status proyek aktif, tombol cepat `Buat Brief Baru`.
  - *Data Tables (Orders, Invoices, Projects):* Tinggi baris `44px`, kolom angka rata kanan memakai `tabular-nums`, status memakai teks + border semantik lembut (tanpa dot animasi).
  - *Message Thread Panel:* Daftar percakapan dengan admin di kiri/atas, area pesan & input balasan bersih di kanan/bawah.
  - *Notification List & Account Settings Form:* Daftar notifikasi terurut waktu dengan status baca/belum dibaca dan form pengaturan profil/kata sandi.
- **State Wajib:** Populated, Empty State (dengan penjelasan + tombol aksi), Loading Skeleton, dan Error State.

## 11. FAQ Accordion
- Daftar pertanyaan `H4` / `<button aria-expanded>` tinggi sentuh $\ge 48px$, ikon `+` / `−` atau chevron sederhana, panel jawaban terbuka halus (`150ms`) tanpa menggeser layout secara kasar.

## 12. Site Footer
- Latar `#0B1726`, grid 4 kolom di desktop, tautan rapi tanpa animasi berlebihan, baris copyright tenang di bawah.
