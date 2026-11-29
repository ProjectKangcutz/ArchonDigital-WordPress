# Struktur Plugin Modular ArchonDigital

Ketiga plugin inti ArchonDigital dirancang secara terpisah agar mudah dirawat, diuji secara independen, dan tetap aman meskipun diaktifkan atau dinonaktifkan dalam urutan apa pun.

---

## 1. Pola Standar Setiap Plugin

Setiap plugin di dalam `plugins/` menerapkan konvensi teknis berikut:
- **Guard akses langsung:** `defined( 'ABSPATH' ) || exit;` di setiap file PHP.
- **Namespace unik:** mencegah tabrakan nama kelas atau fungsi global.
- **Autoloader ringan (`src/Autoloader.php`):** memetakan namespace plugin ke direktori `src/` tanpa mewajibkan Composer pada tahap fondasi.
- **Lifecycle Hooks (`Activator` & `Deactivator`):** dijalankan saat aktivasi/deaktivasi plugin untuk mendaftarkan versi awal dan membersihkan rewrite rules secara aman.
- **Keamanan & WPCS:** seluruh endpoint admin memeriksa `current_user_can( 'manage_options' )`, menggunakan escaping (`esc_html__`, `esc_attr`, `esc_url`), sanitasi input, serta proteksi CSRF nonce untuk operasi form.
- **Independensi Admin Menu:** setiap plugin dapat menambahkan halaman statusnya sendiri dan tidak menimbulkan error fatal apabila plugin lain sedang nonaktif.

---

## 2. Daftar Plugin & Modul

### A. `archondigital-core`
- **Namespace:** `ArchonDigital\Core`
- **File utama:** `plugins/archondigital-core/archondigital-core.php`
- **Modul:**
  - `Lifecycle\Activator`, `Lifecycle\Deactivator`
  - `Admin\AdminMenu` — Halaman ringkasan fondasi WordPress ArchonDigital
  - `Portfolio\PortfolioModule` — Kerangka modul Portfolio & fungsi inti untuk Tahap 2
  - `Security\SecurityHelpers` — Contoh pola helper sanitasi dan verifikasi akses

### B. `archondigital-client-portal` (Aktif — Tahap 4)
- **Namespace:** `ArchonDigital\ClientPortal`
- **File utama:** `plugins/archondigital-client-portal/archondigital-client-portal.php`
- **Dokumentasi detail:** [`docs/client-portal-stage4.md`](./client-portal-stage4.md)
- **Komponen & Modul:**
  - `Database\Schema` & `Database\Migrator` — 6 custom table (`ad_client_briefs`, `ad_service_requests`, `ad_projects`, `ad_project_updates`, `ad_messages`, `ad_notifications`)
  - `Security\Roles` & `Security\RateLimiter` — Role `archondigital_client`, 6 capabilities portal, rate limiting & honeypot
  - `Repositories\*` — Akses SQL *prepared statements* terisolasi per pemilik
  - `Modules\AuthModule` — Registrasi, verifikasi email SHA-256, login/logout, reset kata sandi WP native, profil
  - `Modules\DashboardModule` — Orkestrasi guest (`Views\AuthViews`) & dashboard terproteksi (`Views\DashboardViews`)
  - `Modules\BriefModule` — Pengajuan Client Brief (login & guest), idempotency guard, klaim brief tamu terverifikasi email
  - `Modules\ServiceOrderModule` — Permintaan layanan (7 status) & respons informasi tambahan
  - `Modules\ProjectModule` — Tracking proyek & log progres *read-only* bagi klien
  - `Modules\CommunicationModule` — Komunikasi dua arah klien-admin per entitas
  - `Modules\NotificationModule` — Notifikasi internal dashboard + `wp_mail()` non-blocking
  - `Integration\PageIntegration` & `Api\PortalRestController` — Shortcodes, dynamic blocks, theme pattern bridge, dan REST terproteksi
  - `Admin\PortalAdminPage` & `Admin\AdminActionHandler` — Konsol manajemen admin 6 tab (`ad_portal_manage`)

### C. `archondigital-payments`
- **Namespace:** `ArchonDigital\Payments`
- **File utama:** `plugins/archondigital-payments/archondigital-payments.php`
- **Modul Kerangka:**
  - `Modules\InvoiceModule` — Kerangka pengelolaan invoice
  - `Modules\CheckoutModule` — Kerangka alur pembayaran jasa
  - `Gateways\MidtransGatewayStub` — Kerangka gateway Midtrans tanpa request API dan **tanpa penyimpanan kredensial**
  - `Webhooks\WebhookEndpointStub` — Kerangka route REST API webhook (`archondigital-payments/v1/health` untuk verifikasi status dasar; endpoint webhook transaksi disiapkan pada tahap integrasi)
  - `Admin\PaymentsAdminPage` — Halaman status modul Payments
