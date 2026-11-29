# Design System ArchonDigital (Tahap 2)

Dokumen ini menjadi sumber kebenaran tunggal (*single source of truth*) untuk seluruh keputusan visual, komponen, tipografi, warna, interaksi, dan aksesibilitas **ArchonDigital** (`https://archondigital.web.id/`).

---

## 1. Brand Identity & Visual Direction

- **Posisi Brand:** ArchonDigital adalah penyedia layanan pengembangan website dan solusi teknologi untuk bisnis dan UMKM — meliputi website UMKM & landing page, company profile, website e-commerce, sistem web custom, SEO optimization, VPS & server management, serta digital automation.
- **Bukan Agensi Digital Marketing:** Seluruh copywriting dan visual berfokus pada arsitektur teknis, kejelasan struktur informasi, performa sistem, dan efisiensi operasional — bukan klaim iklan atau metrik marketing semu.
- **Kejujuran Konten:** Karena ArchonDigital belum memiliki klien publik, dilarang menampilkan testimoni palsu, logo klien rekaan, atau angka proyek buatan. Proyek internal dan showcase diberi label eksplisit **Demo** atau **Concept**.
- **Karakter Visual:** Modern, profesional, minimalis, dan *cinematic* melalui ritme kontras antara seksi terang (`#FFFFFF` / `#F3F6FA`) dan seksi gelap (`#0B1726` / `#10243B`), white space lega, garis pemisah halus `1px`, serta penggunaan `#29D5E8` (Cyan) secara terukur sebagai aksen fokus dan aksi utama.
- **Anti-Pattern yang Dilarang:** Gradient berlebihan, efek glassmorphism menyeluruh, cahaya neon berlebihan, animasi berlebih, hero penuh dekorasi, teks Lorem Ipsum, dan statistik fiktif.

---

## 2. Color Palette & Semantic Tokens

### A. Palet Utama & Permukaan (Distribusi 60-30-10)
- **60% Canvas Utama:** White (`#FFFFFF`) pada halaman publik & dashboard terang, atau Dark Surface (`#0B1726`) pada hero/CTA cinematic.
- **30% Permukaan Struktural & Teks:** Light Surface (`#F3F6FA`), Primary Navy (`#10243B`), serta neutral text & hairline border (`#D8E2EE`, `#1E3552`).
- **10% Anggaran Aksen:** Accent Cyan (`#29D5E8`) khusus pada titik aksi utama, fokus keyboard, dan indikator aktif terpilih.

| Token | Hex | Peran & Aturan Penggunaan |
| :--- | :--- | :--- |
| `--ad-color-navy` | `#10243B` | Brand utama, teks heading di latar terang, tombol primary di light mode, surface footer |
| `--ad-color-cyan` | `#29D5E8` | Aksen interaktif, fokus ring, CTA utama pada seksi gelap (`text: #0B1726`), highlight garis tipis |
| `--ad-color-cyan-hover` | `#1EC2D6` | State hover tombol/aksi cyan di seksi gelap |
| `--ad-color-cyan-ink` | `#0A7E8C` | Teks link/label aksen di atas latar putih/terang agar rasio kontras ≥ 4.5:1 terjaga |
| `--ad-color-white` | `#FFFFFF` | Latar konten utama & teks utama di atas seksi gelap |
| `--ad-color-surface-light` | `#F3F6FA` | Latar seksi selang-seling, sidebar dashboard, area kode/input sekunder |
| `--ad-color-surface-dark` | `#0B1726` | Latar hero cinematic, blok CTA penutup gelap, dan footer bawah |
| `--ad-color-surface-dark-elevated` | `#132942` | Kartu/panel di atas latar `#0B1726` |

### B. Neutral Text & Border Tokens
| Token | Hex | Konteks |
| :--- | :--- | :--- |
| `--ad-text-primary` | `#10243B` | Judul & body utama di atas `#FFFFFF` / `#F3F6FA` |
| `--ad-text-secondary` | `#475569` | Paragraf pendukung, deskripsi layanan, subjudul di latar terang |
| `--ad-text-muted` | `#64748B` | Metadata tanggal, caption, helper text (terverifikasi ≥ 4.5:1 di `#FFFFFF`) |
| `--ad-text-dark-primary` | `#FFFFFF` | Judul & body utama di atas `#0B1726` / `#10243B` |
| `--ad-text-dark-secondary` | `#CBD5E1` | Paragraf & metadata di atas latar gelap |
| `--ad-border-light` | `#D8E2EE` | Border `1px` kartu, input, tabel, dan divider di latar terang |
| `--ad-border-dark` | `#1E3552` | Border `1px` panel dan divider di latar gelap |

### C. Semantic Status Tokens (Selalu Dipasangkan dengan Teks/Ikon)
| Status | Teks / Ikon | Latar | Border | Penggunaan |
| :--- | :--- | :--- | :--- | :--- |
| **Success** | `#15803D` | `#ECFDF5` | `#BBF7D0` | Proyek selesai, pembayaran terverifikasi, form terkirim |
| **Warning** | `#B45309` | `#FFFBEB` | `#FDE68A` | Menunggu pembayaran, harga estimasi belum final, review |
| **Error** | `#B91C1C` | `#FEF2F2` | `#FECACA` | Validasi input gagal, invoice jatuh tempo |
| **Info / Demo** | `#0E7490` | `#ECFEFF` | `#A5F3FC` | Label proyek **Demo / Concept**, pembaruan sistem |

---

## 3. Typography Scale & Font Weights

- **Heading Family:** `Manrope` (weights aktif: `600 SemiBold`, `700 Bold`, `800 ExtraBold`). Terapkan `text-wrap: balance` pada judul hero/seksi agar tidak ada baris akhir 1 kata (*orphan*).
- **Body Family:** `Inter` (weights aktif: `400 Regular`, `500 Medium`, `600 SemiBold`).
- **Tabular & Data:** Angka pada tabel harga, invoice, metrik dashboard, dan pagination wajib memakai `font-variant-numeric: tabular-nums`.
- **Kompensasi Optik Dark Mode:** Teks putih di atas `#0B1726` / `#10243B` memakai `letter-spacing: +0.01em` ringan dan weight minimal `400`/`500`.

| Level | Ukuran (Fluid / Fixed) | Line Height | Weight | Tracking | Penggunaan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Display (Hero)** | `clamp(2.25rem, 4vw, 3.5rem)` (`36–56px`) | `1.12` | `800` | `-0.025em` | Hero H1 Homepage |
| **H1 (Page)** | `clamp(2rem, 3.2vw, 2.75rem)` (`32–44px`) | `1.16` | `700` | `-0.02em` | Judul H1 halaman interior & artikel |
| **H2** | `clamp(1.5rem, 2.4vw, 2.125rem)` (`24–34px`) | `1.22` | `700` | `-0.015em` | Judul seksi utama |
| **H3** | `clamp(1.25rem, 1.6vw, 1.5rem)` (`20–24px`) | `1.30` | `700` | `-0.01em` | Judul card, sub-seksi, judul artikel list |
| **H4** | `1.125rem` (`18px`) | `1.38` | `600` | `0em` | Subjudul fitur, FAQ question, widget dashboard |
| **Body Large** | `1.125rem` (`18px`) | `1.65` | `400` | `0em` | Lead paragraph hero & pengantar artikel |
| **Body Default** | `1rem` (`16px`) | `1.65` | `400` | `0em` | Paragraf utama (panjang baris 60–75ch) |
| **Body Small** | `0.875rem` (`14px`) | `1.55` | `400/500` | `0em` | Label form, tabel dashboard, navigasi, footer |
| **Caption / Meta** | `0.75rem` (`12px`) | `1.45` | `500` | `0.02em` | Metadata tanggal, kategori, breadcrumb, helper text |

---

## 4. Spacing Scale

Basis grid kelipatan `4px` (konsisten dengan token `theme.json`):
- `4px` (`space-1`): Jarak ikon ke label teks rapat.
- `8px` (`space-2`): Jarak antar elemen inline, gap label & input.
- `12px` (`space-3`): Gap item list vertikal & kontrol filter.
- `16px` (`space-4`): Padding minimum kontainer mobile, jarak antar paragraf.
- `24px` (`space-6`): Padding standar card & gutter grid desktop.
- `32px` (`space-8`): Padding card besar & pemisah sub-blok.
- `48px` (`space-12`): Jarak antara header seksi dan grid konten.
- `64px`–`96px` (`space-16`–`space-24`): Padding vertikal section (`64px` mobile, `80px` tablet, `96px` desktop).

---

## 5. Container & Grid System

- **Desktop Reference Viewport:** `1440px`
- **Mobile Reference Viewport:** `390px`
- **Wide Container:** `max-width: 1280px` (Header, Footer, tabel perbandingan penuh)
- **Content Container:** `max-width: 1160px` (Hero, grid layanan, portfolio, produk)
- **Prose Container (Artikel & Client Brief):** `max-width: 740px`
- **Grid Columns:**
  - Desktop (`>= 1024px`): 12 kolom, gutter `24px`, padding tepi `32px`.
  - Tablet (`768px–1023px`): 8 kolom, gutter `20px`, padding tepi `24px`.
  - Mobile (`< 768px` / `<= 767px`): 4 kolom, gutter `16px`, padding tepi `16px`.

---

## 6. Breakpoints

| Nama | Rentang Lebar | Perilaku Utama |
| :--- | :--- | :--- |
| **Desktop** | Mulai `1024px` (`>= 1024px`, acuan `1440px`) | Navigasi horizontal penuh, grid multi-kolom (2/3/4), sidebar dashboard tetap (`256px`) |
| **Tablet** | `768–1023px` | Grid 2 kolom untuk card, menu top bar ringkas atau drawer tablet, sidebar dashboard collapsible |
| **Mobile** | Di bawah `768px` (`<= 767px`, acuan `390px`) | Stack 1 kolom vertikal, drawer navigasi mobile, tabel responsif scroll/card-row, tombol full-width pada form |

---

## 7. Border Radius & Shadow

- **Radius:**
  - `4px` (`sm`): Input checkbox, tag status kecil, code block.
  - `6px` (`md`): Button, input text/select, menu item aktif.
  - `8px` (`lg`): Card konten, panel tabel, container alert.
  - `12px` (`xl`): Modal dialog, showcase frame besar.
  - *Aturan nested radius:* `radius_dalam = radius_luar - padding` (atau gunakan `6px` di dalam `12px`).
- **Elevation & Shadow:**
  - Kedalaman maksimal **1 level** per layar.
  - Default card memakai border hairline `1px solid #D8E2EE` tanpa shadow berat.
  - Shadow `0 1px 2px rgba(11, 23, 38, 0.06)` hanya untuk tombol/kontrol terangkat; `0 10px 28px -6px rgba(16, 36, 59, 0.12)` khusus untuk **modal** dan **dropdown**.

---

## 8. Button Variants & States

- **Proporsi Padding & Target Sentuh:** Horizontal $\approx 2\times$ vertikal (`py-2.5 px-5`), dengan ukuran target sentuh minimum **`44 × 44px` pada desktop** dan **`48 × 48px` pada mobile**.
- **Label:** Satu baris (`white-space: nowrap`), bahasa jelas berorientasi aksi.

| Varian | Latar | Teks | Border | Konteks |
| :--- | :--- | :--- | :--- | :--- |
| **Primary (Light Surface)** | `#10243B` | `#FFFFFF` | `none` | Aksi utama di halaman terang |
| **Primary Accent (Dark Surface)** | `#29D5E8` | `#0B1726` (Bold) | `none` | Aksi utama pada Hero gelap & CTA penutup gelap |
| **Secondary Outline** | `transparent` | `#10243B` (terang) / `#FFFFFF` (gelap) | `1px solid #B9C7D9` / `#334E6E` | Aksi sekunder (mis. *Lihat Demo*, *Pelajari Layanan*) |
| **Ghost / Text** | `transparent` | `#10243B` / `#0A7E8C` | `none` | Aksi tersier, link *Baca selengkapnya*, tombol batal modal |
| **Destructive** | `#B91C1C` | `#FFFFFF` | `none` | Hapus draf atau batalkan pesanan |

- **States:**
  - **Hover:** Pergeseran warna halus (`150ms cubic-bezier(0.16, 1, 0.3, 1)`), Primary Navy -> `#1A3658`, Accent Cyan -> `#1EC2D6`.
  - **Focus-Visible:** Outline wajib `2px solid #29D5E8` dengan `outline-offset: 2px`.
  - **Active:** `transform: translateY(1px)` atau kontras sedikit lebih gelap.
  - **Disabled:** `opacity: 0.48`, `cursor: not-allowed`, tanpa efek hover.
  - **Loading:** Ikon spinner `16px` + teks status eksplisit (mis. *"Mengirim..."*), `aria-busy="true"`, tombol terkunci.

---

## 9. Form Elements

- Tinggi input standar: minimum `44px` pada desktop dan minimum `48px` pada mobile agar nyaman disentuh tanpa salah ketuk.
- Border default: `1px solid #B9C7D9`, latar `#FFFFFF`, radius `6px`, padding horizontal `14px`.
- Label wajib berada di atas input (`font-weight: 500`, `14px`, `#10243B`), bukan menggantung sebagai placeholder saja.
- **Focus State:** Border `#10243B` + ring luar `0 0 0 3px rgba(41, 213, 232, 0.25)`.
- **Error State:** Border `#B91C1C` + teks pesan error di bawah field (`13px`, `#B91C1C`, dengan `aria-invalid="true"` dan `aria-describedby`).
- **Success State:** Border `#15803D` + teks konfirmasi.

---

## 10. Navigation & Mobile Navigation

- **Header Top Bar (Kontrak 3 Zona):**
  1. Kiri: Wordmark `ArchonDigital` (1 baris, tanpa subtitle atau badge tempelan).
  2. Tengah: 5 tautan navigasi ringkas 1 baris (`Services`, `Portfolio`, `Pricing`, `Articles`, `Products`).
  3. Kanan: 1 CTA utama (`Konsultasi` atau `Client Brief`) + akses masuk `Portal` teks ringkas.
- **Tinggi Header:** `72px` desktop, `60px` mobile (memenuhi batas sticky mobile $\le 15\%$ tinggi layar).
- **Mobile Navigation (`< 768px` & tablet `<= 1023px`):** Tombol hamburger berukuran minimum `48 × 48px` di mobile (`44 × 44px` di tablet) membuka drawer slide-over penuh/kanan berisi seluruh tautan navigasi, tautan `Client Portal`, dan tombol CTA utama (tinggi item $\ge 48px$), dilengkapi tombol tutup `X` dan dukungan tombol `Esc`.

---

## 11. Cards & Content Sections

- **Aturan Anti-Clutter:**
  - Dilarang menumpuk card di dalam card berborder (*no cards within cards*).
  - Dilarang memakai border tebal di sisi kiri (`border-l-4`).
  - Setiap card hanya memiliki **1 level elevasi** (border `1px solid #D8E2EE` di mode terang atau `#1E3552` di mode gelap).
  - Jarak padding luar card (`24px`) selalu $\ge$ gap antar elemen di dalamnya (`12px–16px`).
- **Ritme Seksi Halaman:** Bergantian antara canvas `#FFFFFF`, `#F3F6FA`, dan seksi aksen `#0B1726` agar mata pembaca tidak lelah.

---

## 12. Badge, Label, Alert & Notification

- **Metadata Kartu (Zero-Pill Discipline):** Kategori, tanggal, dan waktu baca artikel ditampilkan sebagai **teks tenang tanpa kapsul warna** dengan pemisah tipografis (`·`), misalnya: `Infrastruktur · 12 Nov 2026 · 5 mnt baca`.
- **Label Kredibilitas Wajib (Demo / Concept / Estimasi):** Menggunakan label terstruktur berborder tipis `1px` radius `4px` bertuliskan **Demo**, **Concept**, atau **Estimasi Awal** dengan teks dan warna semantik yang jelas — bukan kapsul dekoratif.
- **Alert & Notification Banner:** Menampilkan ikon status + judul singkat + pesan aksi. Tidak pernah mengandalkan warna saja tanpa teks.

---

## 13. Modal & Dropdown

- **Modal:** Lebar maksimal `520px` (konfirmasi) hingga `720px` (pratinjau detail), backdrop `rgba(11, 23, 38, 0.6)`, radius `12px`, shadow elevated, fokus terperangkap (*focus trap*), dapat ditutup via `Esc`, tombol tutup minimum `44 × 44px` (desktop) / `48 × 48px` (mobile), dan klik backdrop.
- **Dropdown:** Border `1px solid #D8E2EE`, shadow elevated, item tinggi minimum `44px` di desktop (`48px` di mobile) agar mudah diklik/sentuh, mendukung navigasi panah keyboard.

---

## 14. Breadcrumb

- Format: `Beranda / Kategori / Judul Halaman` (`<nav aria-label="Breadcrumb">`).
- Ukuran `13px`, teks tautan `#475569` (hover `#10243B`), halaman aktif `#10243B` `font-weight: 600` (`aria-current="page"`).
- Ditempatkan di atas H1 pada halaman interior (`Services`, `Portfolio`, `Articles`, `Article Detail`, `Products`, `Product Detail`, `Client Brief`).

---

## 15. Pagination

- Digunakan pada **Articles** dan **Products**.
- Tombol angka (`tabular-nums`) + `Sebelumnya` / `Berikutnya`, ukuran minimum `44 × 44px` di desktop dan `48 × 48px` di mobile.
- Halaman aktif: latar `#10243B`, teks `#FFFFFF`, `aria-current="page"`.

---

## 16. Footer

- Latar `#0B1726`, teks utama `#FFFFFF`, teks sekunder `#CBD5E1`, border atas `#1E3552`.
- Struktur 4 kolom desktop (2x2 tablet, 1 kolom stack mobile):
  1. **ArchonDigital:** Wordmark, deskripsi singkat bisnis & UMKM, email & domain `archondigital.web.id`.
  2. **Layanan:** Tautan ke 7 kategori layanan utama.
  3. **Eksplorasi:** Portfolio (Demo), Pricing, Articles (`blog.archondigital.web.id` archive), Products, FAQ.
  4. **Klien & Kontak:** Client Brief, Client Portal, Konsultasi, WhatsApp.
- Baris bawah tenang: Hak cipta ArchonDigital + tautan kebijakan privasi & syarat layanan (tanpa ticker atau indikator status fiktif).

---

## 17. Interaction States (Hover, Focus, Active, Disabled, Loading)

| State | Perilaku Standar |
| :--- | :--- |
| **Hover** | Perubahan latar/teks `150ms cubic-bezier(0.16, 1, 0.3, 1)` pada properti non-layout; underline muncul pada link teks |
| **Focus (`:focus-visible`)** | Ring tegas `2px solid #29D5E8` + `outline-offset: 2px` di seluruh elemen interaktif |
| **Active / Selected** | Kontras latar meningkat atau indikator garis cyan `2px` pada tab/navigasi aktif |
| **Disabled** | `opacity: 0.48`, `pointer-events: none`, label tetap terbaca |
| **Loading** | Skeleton shimmer halus (`#E8EEF5` ke `#F3F6FA`) sesuai geometri konten pada tabel/katalog, atau spinner pada tombol submit |

---

## 18. Accessibility & Color Contrast

- **Target Kepatuhan:** WCAG 2.1 Level AA (kontras teks normal $\ge 4.5:1$, teks besar & komponen UI $\ge 3:1$).
- **Audit Pasangan Warna Terverifikasi:**
  - `#10243B` di atas `#FFFFFF` = **14.9 : 1** (AAA)
  - `#10243B` di atas `#F3F6FA` = **13.8 : 1** (AAA)
  - `#475569` di atas `#FFFFFF` = **7.5 : 1** (AAA)
  - `#64748B` di atas `#FFFFFF` = **4.7 : 1** (AA)
  - `#FFFFFF` di atas `#0B1726` = **17.8 : 1** (AAA)
  - `#CBD5E1` di atas `#0B1726` = **12.2 : 1** (AAA)
  - `#0B1726` di atas `#29D5E8` = **10.7 : 1** (AAA) — *oleh karena itu tombol cyan **wajib** memakai teks `#0B1726`, bukan teks putih!*
  - `#0A7E8C` di atas `#FFFFFF` = **4.8 : 1** (AA) — *tautan cyan di latar putih **wajib** memakai `#0A7E8C`, bukan `#29D5E8`.*
- **Keyboard & Motion:** Skip-to-content link di awal DOM, urutan tab logis, serta `@media (prefers-reduced-motion: reduce)` menonaktifkan transisi perpindahan.
