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

### B. `archondigital-client-portal`
- **Namespace:** `ArchonDigital\ClientPortal`
- **File utama:** `plugins/archondigital-client-portal/archondigital-client-portal.php`
- **Modul Kerangka:**
  - `Modules\AuthModule` — Kerangka registrasi & login klien
  - `Modules\DashboardModule` — Kerangka dashboard klien
  - `Modules\BriefModule` — Kerangka Client Brief
  - `Modules\ServiceOrderModule` — Kerangka pemesanan jasa
  - `Modules\CommunicationModule` — Kerangka komunikasi klien-admin
  - `Admin\PortalAdminPage` — Halaman status modul Client Portal

### C. `archondigital-payments`
- **Namespace:** `ArchonDigital\Payments`
- **File utama:** `plugins/archondigital-payments/archondigital-payments.php`
- **Modul Kerangka:**
  - `Modules\InvoiceModule` — Kerangka pengelolaan invoice
  - `Modules\CheckoutModule` — Kerangka alur pembayaran jasa
  - `Gateways\MidtransGatewayStub` — Kerangka gateway Midtrans tanpa request API dan **tanpa penyimpanan kredensial**
  - `Webhooks\WebhookEndpointStub` — Kerangka route REST API webhook (`archondigital-payments/v1/health` untuk verifikasi status dasar; endpoint webhook transaksi disiapkan pada tahap integrasi)
  - `Admin\PaymentsAdminPage` — Halaman status modul Payments
