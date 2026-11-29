# Design Handoff untuk Implementasi WordPress Native Block Theme (Tahap 3)

Dokumen ini memetakan seluruh hasil Design System Tahap 2 agar siap diimplementasikan ke dalam `themes/archondigital-theme/` pada **Tahap 3** menggunakan Gutenberg dan Full Site Editing (tanpa Elementor).

---

## 1. Pemetaan Token ke `themes/archondigital-theme/theme.json`

Pada Tahap 3, `theme.json` (versi 3) perlu dilengkapi/diperluas dari daftar token `design-system/tokens.json`:
- **Color Palette (`settings.color.palette`):**
  - `navy`: `#10243B`
  - `cyan`: `#29D5E8`
  - `cyan-ink`: `#0A7E8C`
  - `white`: `#FFFFFF`
  - `surface`: `#F3F6FA`
  - `dark-surface`: `#0B1726`
  - `dark-elevated`: `#132942`
  - `slate`: `#475569`
  - `muted`: `#64748B`
  - `border`: `#D8E2EE`
  - `border-dark`: `#1E3552`
- **Typography (`settings.typography`):**
  - `fontFamilies`: `manrope` (heading) & `inter` (body), plus `jetbrains-mono` untuk blok kode/data tabular.
  - `fontSizes`: `small` (`0.875rem`), `medium` (`1rem`), `large` (`clamp(1.125rem, 1.4vw, 1.25rem)`), `x-large` (`clamp(1.5rem, 2.4vw, 2.125rem)`), `xx-large` (`clamp(2rem, 3.2vw, 2.75rem)`), `display` (`clamp(2.25rem, 4vw, 3.5rem)`).
- **Layout & Spacing:** `contentSize: "1160px"`, `wideSize: "1280px"`, basis spacing `4px`.
- **Responsive & Touch Target Wajib (Implementasi CSS/Block Theme Tahap 3):**
  - Header desktop: `72px` (`>= 1024px`, acuan `1440px`), header mobile: `60px` (`< 768px`, acuan `390px`), tablet `768–1023px`.
  - Target sentuh minimum: `44 × 44px` di desktop dan `48 × 48px` di mobile untuk seluruh tombol Gutenberg (`wp-block-button__link`), navigasi mobile, input form, dan pagination.

---

## 2. Pemetaan Halaman ke Template FSE & Block Patterns

| Halaman Tahap 2 | Implementasi FSE Tahap 3 | Blok Inti Gutenberg |
| :--- | :--- | :--- |
| **Header & Footer** | `parts/header.html`, `parts/footer.html` | `wp:site-title`, `wp:navigation`, `wp:buttons`, `wp:columns` |
| **Homepage** | `templates/front-page.html` + `patterns/hero-*.php`, `patterns/services-*.php`, `patterns/workflow.php`, `patterns/faq.php` | `wp:group`, `wp:columns`, `wp:heading`, `wp:query`, `wp:details` |
| **Services** | `templates/page.html` + `patterns/services-detail.php` | `wp:group`, `wp:columns`, `wp:list`, `wp:details` |
| **Portfolio & Detail** | `templates/archive-ad_portfolio.html` & `templates/single-ad_portfolio.html` (terhubung ke `archondigital-core`) | `wp:query`, `wp:post-featured-image`, `wp:post-terms` |
| **Pricing** | `templates/page.html` + `patterns/pricing-table.php` | `wp:columns`, `wp:table`, `wp:details` |
| **Articles & Detail** | `templates/home.html` / `archive.html` & `templates/single.html` | `wp:query`, `wp:search`, `wp:post-title`, `wp:post-content` |
| **Products & Detail** | Pola siap blok WooCommerce (`archive-product.html`, `single-product.html` pada tahap e-commerce) | `wp:query` / WooCommerce Product Collection blocks |
| **Client Brief & Contact** | `templates/page.html` + pola formulir/blok dari `archondigital-client-portal` | `wp:group`, `wp:columns`, shortcode/dynamic block plugin |
| **Client Dashboard** | Template terisolasi (`page-client-portal.html`) tanpa header/footer marketing penuh, dirender oleh `archondigital-client-portal` | Dynamic block / template wrapper khusus portal |

---

## 3. Catatan Kesiapan Plugin untuk Tahap 3+

- **`archondigital-core`:** Mendaftarkan CPT `ad_portfolio` dan taksonomi kategori proyek serta label status (`Demo`, `Concept`, `Klien`) sesuai struktur kartu pada `02-ui-components.md`.
- **`archondigital-client-portal`:** Menggunakan layout workspace `sidebar 256px + main #F3F6FA` dan pola komponen tabel `44px` + status semantik untuk Client Brief & Client Dashboard.
- **`archondigital-payments`:** Menyediakan data invoice dan status pembayaran untuk dirender pada tab `Invoice & Pembayaran` di Client Dashboard.
