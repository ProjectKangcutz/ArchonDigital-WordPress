# Arsitektur Proyek ArchonDigital

## 1. Prinsip Pemisahan Kode (Repository Isolation)

Repository ArchonDigital dirancang menggunakan pendekatan **Clean Custom Code Repository**:

- **WordPress Core tidak disimpan di Git.** Core WordPress dikelola oleh instalasi Laragon lokal (dan lingkungan produksi DirectAdmin nantinya) agar repository tetap ringan, aman saat upgrade WordPress, dan bebas konflik file vendor.
- **Konfigurasi rahasia tidak disimpan di Git.** File `wp-config.php`, kredensial database, salt/auth keys, dan kunci API pihak ketiga (seperti Midtrans di tahap lanjutan) hanya berada di lingkungan lokal/server masing-masing.
- **Seluruh logika bisnis berada di Plugin, bukan di Theme.** Pergantian atau pembaruan tampilan di `archondigital-theme` tidak boleh menghapus atau merusak data bisnis yang dikelola oleh plugin.

---

## 2. Arsitektur Komponen

```text
+-------------------------------------------------------------------+
|                   WordPress Core (Laragon / Server)               |
+-------------------------------------------------------------------+
        |                                       |
        v                                       v
+-----------------------+       +-----------------------------------+
| Custom Block Theme    |       | Modular Plugins                   |
| archondigital-theme   |       |                                   |
| - FSE Templates       |       | 1. archondigital-core             |
| - Template Parts      |       |    - Bootstrapping & Registry     |
| - theme.json Tokens   |       |    - Portfolio Module (Stub)      |
| - Base Patterns       |       |                                   |
+-----------------------+       | 2. archondigital-client-portal    |
                                |    - Auth, Verify & Reset Password|
                                |    - Client Dashboard (Owner-Only)|
                                |    - Client Brief (Auth & Guest)  |
                                |    - Service Requests & Projects  |
                                |    - 2-Way Messages & Notifs      |
                                |    - 6 Custom DB Tables + Admin   |
                                |                                   |
                                | 3. archondigital-payments         |
                                |    - Invoices (Stub)              |
                                |    - Checkout Flow (Stub)         |
                                |    - Midtrans Stub (No Keys)      |
                                |    - Webhook Endpoint (Stub)      |
                                +-----------------------------------+
```

---

## 3. Batas Tanggung Jawab Tiap Komponen

| Komponen | Status & Tanggung Jawab Terimplementasi | Target Tahap Berikutnya |
| :--- | :--- | :--- |
| `archondigital-theme` | Custom Block Theme lengkap (Tahap 3): `theme.json` tokens, template FSE publik, pattern, responsive & SEO-friendly | Pemeliharaan visual sejalan dengan integrasi lanjutan |
| `archondigital-core` | Namespace `ArchonDigital\Core`, PSR-style autoloader, lifecycle hooks, halaman status admin, kerangka `PortfolioModule` | Custom Post Type Portfolio, taksonomi layanan/industri, helper utilitas bersama |
| `archondigital-client-portal` | Implementasi penuh Tahap 4: role `archondigital_client`, autentikasi & verifikasi email, Client Brief (login & guest + verified claim), dashboard klien, permintaan layanan, tracking proyek, pesan 2 arah, notifikasi, REST terproteksi, dan konsol admin (`docs/client-portal-stage4.md`) | Integrasi tautan invoice/status pembayaran pada Tahap 5–6 tanpa duplikasi skema portal |
| `archondigital-payments` | Kerangka modul Invoice, Checkout, `MidtransGatewayStub`, dan stub REST Webhook | Integrasi Midtrans Snap/Core API melalui environment secret, pembuatan invoice PDF/HTML, verifikasi signature webhook |

---

## 4. Lingkungan Target

- **Pengembangan Lokal:** Laragon (Apache/Nginx, PHP 8.1+, MySQL 8/MariaDB), WP-CLI (opsional), Git.
- **Produksi Target:** `archondigital.web.id` di hosting DirectAdmin dengan WordPress + MySQL.
- **Editor:** Native Gutenberg & Full Site Editing (tanpa Elementor atau page builder pihak ketiga).
