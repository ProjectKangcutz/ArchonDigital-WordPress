# ArchonDigital — WordPress Foundation (Tahap 1)

Repository resmi fondasi proyek WordPress untuk **ArchonDigital** (`archondigital.web.id`). Repository ini menyimpan seluruh source code kustom ArchonDigital (satu Custom Block Theme native Gutenberg/FSE dan tiga plugin modular), dokumentasi teknis, serta contoh konfigurasi lokal tanpa kredensial.

> **Catatan Penting Repository:** Repository ini **tidak** menyimpan WordPress Core, database MySQL, folder `wp-content/uploads/`, cache, log, maupun file konfigurasi lokal (`wp-config.php`). Komponen-komponen tersebut dikelola langsung di lingkungan WordPress lokal (Laragon) maupun server produksi.

---

## Persyaratan Sistem (Sesuai Kompatibilitas Kode)

- **WordPress:** `6.5` atau lebih baru (konfigurasi `theme.json` versi 3 optimal untuk WordPress `6.6+` / `6.7+`)
- **PHP:** `8.1` atau lebih baru (seluruh file menggunakan `declare(strict_types=1);` dan typed properties/methods PHP 8.1+)
- **Database:** MySQL `8.0+` atau MariaDB `10.6+`
- **Lingkungan Lokal:** Laragon (`C:\laragon\www\archondigital`, URL `http://archondigital.test/`, database `archondigital`)
- **Editor:** Native Gutenberg / Full Site Editing (tanpa Elementor atau page builder eksternal)

---

## Struktur Direktori

```text
ArchonDigital-WordPress/
├── themes/
│   └── archondigital-theme/           # Native WordPress Block Theme (Gutenberg / FSE)
├── plugins/
│   ├── archondigital-core/            # Plugin inti, orkestrasi modul & kerangka portfolio
│   ├── archondigital-client-portal/   # Kerangka portal klien, brief & komunikasi
│   └── archondigital-payments/        # Kerangka invoice, pembayaran & stub Midtrans
├── docs/
│   ├── architecture.md                # Arsitektur proyek & batas tanggung jawab modul
│   ├── theme-structure.md             # Dokumentasi Block Theme & token desain
│   ├── plugin-structure.md            # Dokumentasi struktur modular ketiga plugin
│   ├── local-installation-laragon.md  # Panduan instalasi & sinkronisasi di Laragon
│   ├── git-workflow.md                # Panduan Git, commit & sinkronisasi repository
│   ├── security-policy.md             # Kebijakan keamanan & file yang dilarang masuk Git
│   └── examples/
│       └── wp-config-local.example.php # Contoh konfigurasi wp-config lokal tanpa secret
├── .gitignore                         # Aturan pengecualian Core WP, DB, secret, upload & log
└── README.md                          # Dokumen utama proyek
```

---

## Penjelasan Theme & Plugin

### 1. Theme: `archondigital-theme`
Native WordPress Block Theme (Full Site Editing) yang mendefinisikan token visual awal di `theme.json` versi 3:
- **Warna:** Navy (`#10243B`), Cyan (`#29D5E8`), White (`#FFFFFF`), Light Surface (`#F3F6FA`), beserta netral pendukung.
- **Tipografi:** `Manrope` untuk heading (`h1`–`h6`) dan `Inter` untuk teks isi.
- **Struktur FSE:** `templates/` (`index.html`, `page.html`, `single.html`, `404.html`), `parts/` (`header.html`, `footer.html`), `patterns/foundation-section.php`, serta aset di `assets/`.

### 2. Plugin: `archondigital-core` (`ArchonDigital\Core`)
Plugin inti dengan autoloader PSR-4 dan hook aktivasi/deaktivasi. Berfungsi sebagai fondasi menu admin utama **ArchonDigital**, utilitas keamanan (`SecurityHelpers`), dan kerangka `PortfolioModule` untuk tahap berikutnya.

### 3. Plugin: `archondigital-client-portal` (`ArchonDigital\ClientPortal`)
Kerangka plugin independen untuk portal klien yang menyiapkan modul stub: `AuthModule` (registrasi & login), `DashboardModule`, `BriefModule` (Client Brief), `ServiceOrderModule` (pemesanan jasa), dan `CommunicationModule` (komunikasi admin).

### 4. Plugin: `archondigital-payments` (`ArchonDigital\Payments`)
Kerangka plugin independen untuk `InvoiceModule`, `CheckoutModule`, `MidtransGatewayStub`, dan `WebhookEndpointStub`. Pada Tahap 1 tidak melakukan request API live dan tidak menyimpan kredensial apa pun.

---

## Cara Clone Repository ke Komputer Lokal

Clone repository `ArchonDigital-WordPress` ke direktori target lokal `C:\laragon\repos\archondigital-wp` (terpisah dari instalasi WordPress Core di `C:\laragon\www\archondigital`):

```cmd
git clone https://github.com/<akun-atau-organisasi>/ArchonDigital-WordPress.git C:\laragon\repos\archondigital-wp
```

---

## Cara Menghubungkan Source Code ke WordPress Lokal (Windows Junction)

Pastikan instalasi WordPress lokal Anda sudah tersedia di `C:\laragon\www\archondigital` (URL: `http://archondigital.test/`, database: `archondigital`).

Buka **Laragon Terminal** atau **Command Prompt (cmd)**, lalu buat Windows Directory Junction (`mklink /J`):

```cmd
mklink /J "C:\laragon\www\archondigital\wp-content\themes\archondigital-theme" "C:\laragon\repos\archondigital-wp\themes\archondigital-theme"

mklink /J "C:\laragon\www\archondigital\wp-content\plugins\archondigital-core" "C:\laragon\repos\archondigital-wp\plugins\archondigital-core"

mklink /J "C:\laragon\www\archondigital\wp-content\plugins\archondigital-client-portal" "C:\laragon\repos\archondigital-wp\plugins\archondigital-client-portal"

mklink /J "C:\laragon\www\archondigital\wp-content\plugins\archondigital-payments" "C:\laragon\repos\archondigital-wp\plugins\archondigital-payments"
```

*(Jika folder tujuan dengan nama sama sudah ada dan kosong di `wp-content/`, hapus terlebih dahulu sebelum menjalankan `mklink /J`.)*

---

## Cara Aktivasi Theme dan Plugin

### Melalui WordPress Admin (`http://archondigital.test/wp-admin`)
1. Masuk ke **Appearance > Themes**, pilih **ArchonDigital Theme**, lalu klik **Activate**.
2. Masuk ke **Plugins > Installed Plugins**, lalu aktifkan:
   - **ArchonDigital Core**
   - **ArchonDigital Client Portal**
   - **ArchonDigital Payments**

### Melalui WP-CLI (di `C:\laragon\www\archondigital`)
```bash
wp theme activate archondigital-theme
wp plugin activate archondigital-core archondigital-client-portal archondigital-payments
wp theme status
wp plugin status
```

---

## Cara Menjalankan Pemeriksaan PHP di Laragon

Jalankan pemeriksaan sintaks PHP (`php -l`) pada seluruh file PHP theme dan plugin melalui Laragon Terminal (PowerShell) di dalam `C:\laragon\repos\archondigital-wp`:

```powershell
Get-ChildItem -Path themes,plugins -Filter *.php -Recurse | ForEach-Object { php -l $_.FullName }
```

Selain itu, aktifkan `WP_DEBUG` dan `WP_DEBUG_LOG` pada `wp-config.php` lokal (lihat `docs/examples/wp-config-local.example.php`) lalu pastikan `C:\laragon\www\archondigital\wp-content\debug.log` tidak mencatat fatal error, warning, atau notice saat mengakses frontend maupun WP Admin.

---

## Dokumentasi Lengkap

- [Arsitektur Proyek](docs/architecture.md)
- [Struktur Custom Block Theme](docs/theme-structure.md)
- [Struktur Plugin Modular](docs/plugin-structure.md)
- [Instalasi & Sinkronisasi Lokal di Laragon](docs/local-installation-laragon.md)
- [Panduan Git & Sinkronisasi Kode](docs/git-workflow.md)
- [Kebijakan Keamanan & Aturan Git](docs/security-policy.md)
