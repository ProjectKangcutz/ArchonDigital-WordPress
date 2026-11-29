# Aturan Responsive Design, Aksesibilitas, dan Struktur SEO

---

## 1. Aturan Responsive Design

### Tabel Standar Nilai Responsif
| Ketentuan | Nilai |
| :--- | :--- |
| **Header desktop** | `72px` |
| **Header mobile** | `60px` |
| **Target sentuh desktop** | Minimum `44 × 44px` |
| **Target sentuh mobile** | Minimum `48 × 48px` |
| **Breakpoint mobile** | Di bawah `768px` (`<= 767px`) |
| **Breakpoint tablet** | `768–1023px` |
| **Breakpoint desktop** | Mulai `1024px` (`>= 1024px`) |
| **Desktop reference viewport** | `1440px` |
| **Mobile reference viewport** | `390px` |
| **Spacing base** | `4px` |

1. **Zero Horizontal Overflow:** Seluruh wrapper utama menerapkan `overflow-x: clip` (bukan `hidden` agar `position: sticky` tetap bekerja pada TOC artikel), dan elemen gambar/tabel/kode diberi `max-width: 100%`.
2. **Fluid Typography & Spacing:** Ukuran heading memakai `clamp()` sehingga transisi ukuran antara Desktop (`1440px`), Tablet (`768px`), dan Mobile (`390px`) proporsional tanpa lonjakan kasar, dengan kelipatan spacing dasar `4px`.
3. **Touch Target Minimum:** Seluruh tombol, input, item navigasi drawer, accordion FAQ, filter, dan pagination wajib berukuran minimum **`44 × 44px` pada desktop** dan minimum **`48 × 48px` pada mobile**.
4. **Sticky Budget Mobile:** Hanya top header (`60px`) yang diizinkan sticky di mobile ($\le 15\%$ dari tinggi viewport `667px–844px`). Jangan menumpuk sticky bar promosi atau floating WhatsApp besar yang menutupi teks.
5. **Tabel Responsif:** Tabel perbandingan paket dan tabel dashboard menggunakan kontainer `overflow-x: auto` pada tablet dan bertransformasi ke tampilan kartu terstruktur di mobile bila kolom melebihi 3 bidang.

---

## 2. Aksesibilitas & Navigasi Keyboard

- **Hierarki Semantik:** Setiap halaman wajib menggunakan landmark `<header>`, `<nav>`, `<main>`, `<article>` (bila relevan), dan `<footer>`.
- **Single H1 per Halaman:** Setiap halaman hanya memiliki tepat satu `<h1>` yang mendeskripsikan topik utama halaman tersebut.
- **Urutan Tab & Focus Ring:** Tidak menghapus `outline` tanpa pengganti; seluruh elemen interaktif memakai `:focus-visible { outline: 2px solid #29D5E8; outline-offset: 2px; }`.
- **Kontras Warna:** Semua teks memenuhi rasio minimal `4.5:1` (normal) dan `3:1` (besar). Teks putih dilarang diletakkan di atas `#29D5E8`.

---

## 3. Struktur SEO & Arsitektur Konten

### A. Hierarki Heading (`H1`–`H6`)
- `H1`: Judul utama halaman atau judul artikel.
- `H2`: Seksi utama atau bab utama artikel (ditampilkan di Table of Contents).
- `H3`: Judul card layanan, produk, proyek demo, atau sub-bab artikel.
- `H4`: Pertanyaan FAQ, label widget sidebar, atau sub-poin teknis.
- Tidak boleh melompati level heading (misalnya `H1` langsung ke `H4`).

### B. Dukungan Migrasi Artikel (`blog.archondigital.web.id`)
- Struktur template **Detail Artikel** dirancang untuk menampung artikel teknis panjang dari `blog.archondigital.web.id` secara rapi:
  - Breadcrumb terstruktur (`Beranda / Articles / Kategori / Judul`).
  - Metadata artikel (penulis, tanggal terbit, tanggal pembaruan, kategori tunggal/ganda, estimasi waktu baca).
  - Featured Image `16:9` dengan `alt` deskriptif.
  - Lebar kolom baca `65–75` karakter (`max-width: 740px`) dengan `line-height: 1.7`.
  - **Table of Contents (TOC)** otomatis dari heading `H2`–`H3`.
  - **Internal Linking & CTA Kontekstual:** Blok tautan halus di tengah/akhir artikel menuju layanan atau produk terkait (mis. artikel tentang VPS merujuk ke layanan *VPS & Server Management*).
  - **Related Articles:** 3 artikel terkait berdasarkan kategori yang sama.

### C. Kesiapan Katalog Produk WooCommerce
- Grid **Products** dan layout **Detail Produk** mengikuti struktur standar blok/template WooCommerce (thumbnail `4:3`, kategori, judul, variasi lisensi, harga, tombol `Add to Cart` / `Beli Produk`, tab deskripsi & spesifikasi) sehingga tidak memerlukan perombakan visual besar ketika WooCommerce diaktifkan pada tahap lanjutan.
