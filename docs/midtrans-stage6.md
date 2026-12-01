# Dokumentasi Teknis Tahap 6 — Integrasi Payment Gateway Midtrans Snap

Dokumen ini menjelaskan implementasi resmi **Midtrans Snap Payment Gateway** di dalam plugin `plugins/archondigital-payments/` untuk toko produk digital WooCommerce ArchonDigital.

---

## 1. Arsitektur Integrasi

WooCommerce tetap menjadi **satu-satunya sumber kebenaran (*single source of truth*)** untuk:
- Cart & Checkout (baik WooCommerce Checkout Block maupun Checkout klasik)
- Orders & Order Status (`pending`, `on-hold`, `processing`, `completed`, `failed`, `cancelled`, `refunded`)
- Customer Purchases & Digital Download Permissions (`wc_downloadable_product_permissions`)

Midtrans hanya menangani:
- Pembuatan sesi transaksi Snap (`Snap API` server-side)
- Antarmuka pembayaran pelanggan (Snap Hosted Redirect atau Snap Popup Modal)
- Notifikasi status transaksi server-to-server melalui Webhook REST API

### Pemisahan Komponen (`plugins/archondigital-payments/`)
| Komponen | Tanggung Jawab | File |
| :--- | :--- | :--- |
| **HTTP Client Server-Side** | Request HTTPS `Snap API` & `Core v2 API` (Basic Auth Server Key, TLS `sslverify=true`, redaksi secret pada log) | `src/Gateways/MidtransClient.php` |
| **WooCommerce Gateway** | Gateway resmi `archondigital_midtrans` (`WC_Payment_Gateway`), pengaturan Sandbox/Production, pembuatan transaksi Snap, penyimpanan metadata HPOS, dan refund API | `src/Gateways/MidtransGateway.php` |
| **Checkout Block Support** | Integrasi `AbstractPaymentMethodType` agar Midtrans tampil dan dapat dipilih pada blok `wp:woocommerce/checkout` tanpa membocorkan Server Key | `src/Gateways/MidtransBlocksSupport.php` & `assets/js/midtrans-blocks.js` |
| **Snap Popup Script** | Peluncur modal Snap pada halaman `order-pay` ketika mode *Snap Popup* dipilih (tetap menunggu webhook untuk status *paid*) | `assets/js/midtrans-snap-pay.js` |
| **Webhook Handler** | Endpoint `POST /wp-json/archondigital-payments/v1/midtrans/notification` dengan verifikasi SHA-512, validasi order & nominal, lock konkurensi, idempotensi, dan pemetaan siklus hidup order | `src/Webhooks/MidtransWebhookHandler.php` |
| **Order Detail Admin** | Panel metadata transaksi Midtrans pada halaman detail order WP Admin (kompatibel HPOS & CPT `shop_order`) | `src/Admin/OrderPaymentMeta.php` |
| **Halaman Status Admin** | Ringkasan kesiapan gateway, environment aktif, status kredensial (tanpa menampilkan nilai rahasia), dan URL webhook | `src/Admin/PaymentsAdminPage.php` |

### Alur Transaksi & Keamanan
1. Pelanggan memilih **Pembayaran Online (Midtrans Snap)** di `/checkout/` dan menekan **Place Order**.
2. Server WordPress/WooCommerce memanggil `MidtransGateway::process_payment( $order_id )` menggunakan **Server Key** secara *server-side* untuk membuat transaksi Snap dengan referensi unik `AD-{wc_order_id}-{suffix}` dan nominal bulat `IDR` dari `$order->get_total()`.
3. Pelanggan diarahkan ke halaman Snap Midtrans (atau modal Snap di endpoint `order-pay`).
4. **Redirect browser (`finish` / `onSuccess`) TIDAK pernah mengubah status order menjadi paid dan TIDAK pernah membuka akses unduhan digital.**
5. Midtrans mengirim HTTP `POST` JSON ke endpoint webhook `/wp-json/archondigital-payments/v1/midtrans/notification`.
6. `MidtransWebhookHandler` memverifikasi:
   - `signature_key` SHA-512 (`hash('sha512', order_id . status_code . gross_amount . server_key)`) via `hash_equals()`.
   - Kecocokan WooCommerce Order (`AD-{id}-...` + metadata `_archondigital_midtrans_order_id` / riwayat percobaan) dan metode pembayaran `archondigital_midtrans`.
   - Kecocokan mata uang (`IDR`) dan nominal bulat order.
   - Idempotensi event (`_archondigital_midtrans_processed_events`) + lock transient agar notifikasi berulang tidak memproses order dua kali.
7. Pada `settlement` atau `capture` (`fraud_status = accept`), handler memanggil `$order->payment_complete( $transaction_id )` sehingga WooCommerce mengubah status order sesuai aturan produk digital (`completed` / `processing`) dan menerbitkan izin unduhan file secara native.

---

## 2. Konfigurasi Sandbox

### Opsi A — Kredensial via `wp-config.php` / Environment Server (Direkomendasikan untuk Produksi & Staging)
Tambahkan konstanta berikut pada `wp-config.php` (di luar Git, jangan pernah commit ke repository):
```php
define( 'ARCHONDIGITAL_MIDTRANS_CLIENT_KEY', 'SB-Mid-client-xxxxxxxx' );
define( 'ARCHONDIGITAL_MIDTRANS_SERVER_KEY', 'SB-Mid-server-xxxxxxxx' );
```
Apabila konstanta ini didefinisikan, plugin akan memprioritaskannya di atas kolom form pengaturan WooCommerce.

### Opsi B — Pengaturan Melalui WP Admin
1. Pastikan mata uang toko pada **WooCommerce → Settings → General → Currency** adalah **Indonesian Rupiah (`IDR`)**.
2. Buka **WooCommerce → Settings → Payments → Midtrans Snap (ArchonDigital)**.
3. Atur:
   - **Aktifkan / Nonaktifkan:** Centang untuk mengaktifkan gateway.
   - **Environment Midtrans:** Pilih **Sandbox (Pengujian)** (default selalu `sandbox` dan nonaktif).
   - **Mode Tampilan Snap:** Pilih **Snap Redirect Page** (paling stabil untuk Checkout Block) atau **Snap Popup Modal**.
   - **Client Key** & **Server Key:** Isi kredensial **Sandbox** dari Midtrans Dashboard (`Settings → Access Keys`).
   - **Debug Logging:** Centang saat pengujian untuk mencatat log ke **WooCommerce → Status → Logs** (`archondigital-midtrans`). Server Key otomatis disensor (`[REDACTED]`).
4. Klik **Save changes**.
5. Pastikan gateway bawaan seperti **Direct bank transfer (`bacs`)** atau **Check payments (`cheque`)** tetap dapat hidup berdampingan jika diaktifkan.

---

## 3. Pengaturan Webhook & Pengujian Lokal (Laragon + HTTPS Publik)

Endpoint webhook resmi plugin:
```text
https://<domain-publik-anda>/wp-json/archondigital-payments/v1/midtrans/notification
```

### Pengaturan di Midtrans Dashboard (Sandbox)
1. Masuk ke **Midtrans Dashboard (Sandbox)** → **Settings → Configuration**.
2. Pada **Payment Notification URL**, masukkan URL HTTPS publik yang mengarah ke endpoint di atas.
3. Simpan perubahan.

### Catatan Pengujian Webhook dari Laragon (`http://archondigital.test/`)
Midtrans cloud tidak dapat mengirim webhook ke domain lokal `.test` atau `localhost`. Untuk menguji webhook nyata di Laragon:
1. Jalankan tunnel HTTPS publik menuju vhost Laragon:
   - **Disarankan jika membuka storefront via ngrok:** tambahkan `ServerAlias *.ngrok-free.app *.ngrok-free.dev *.ngrok.io *.ngrok.app *.trycloudflare.com` pada vhost `archondigital.test` di Laragon Apache (`etc/apache2/sites-enabled/auto.archondigital.test.conf` lalu restart Apache) dan jalankan `ngrok http 80` tanpa `--host-header` agar `Host` tetap berisi domain ngrok.
   - **Jika tetap memakai `--host-header=archondigital.test`:** jalankan `ngrok http --host-header=archondigital.test 80` dan pastikan header `X-Forwarded-Host` ikut diteruskan (atau tambahkan `--request-header-add "X-Forwarded-Host: <subdomain>.ngrok-free.app"` jika versi ngrok tidak mengirim `X-Forwarded-Host` saat `Host` di-rewrite).
   - Untuk **Cloudflare Tunnel**: `cloudflared tunnel --url http://archondigital.test --http-host-header=archondigital.test`.
2. Salin blok **Deteksi HTTPS & Host Reverse Proxy Lokal** dari [`docs/examples/wp-config-local.example.php`](examples/wp-config-local.example.php) ke `C:\laragon\www\archondigital\wp-config.php` (tepat sebelum `require_once ABSPATH . 'wp-settings.php';`) agar `is_ssl()`, `home_url()`, `site_url()`, `get_theme_file_uri()`, dan `plugins_url()` memakai host tunnel HTTPS tanpa mengubah URL di database.
3. Gunakan URL HTTPS publik sementara dari tunnel tersebut pada **Payment Notification URL** di Midtrans Sandbox Dashboard:
   `https://<subdomain-tunnel>/wp-json/archondigital-payments/v1/midtrans/notification`
4. Pastikan **Settings → Permalinks** WordPress menggunakan **Post name** (`/%postname%/`) agar `/wp-json/` aktif.

---

## 4. Pemetaan Status Midtrans → WooCommerce

| Status Midtrans | Kondisi / Fraud Status | Aksi WooCommerce | Akses Download Digital |
| :--- | :--- | :--- | :--- |
| `settlement` | Valid & nominal cocok | `$order->payment_complete( $txn_id )` | Aktif mengikuti aturan WooCommerce |
| `capture` | `fraud_status = accept` (atau kosong) | `$order->payment_complete( $txn_id )` | Aktif mengikuti aturan WooCommerce |
| `capture` | `fraud_status = challenge` | Status `on-hold` | Belum aktif (menunggu review) |
| `capture` | `fraud_status = deny` | Status `failed` | Ditolak |
| `pending` | Menunggu pembayaran | Tetap `pending` | Belum aktif |
| `deny`, `failure` | Gagal / ditolak | Status `failed` | Tidak aktif |
| `cancel`, `expire` | Dibatalkan / kedaluwarsa (attempt aktif) | Status `cancelled` | Tidak aktif |
| `refund`, `partial_refund` | Refund terverifikasi | `wc_create_refund()` (sync status `refunded` pada full refund) | Dicabut otomatis oleh WooCommerce saat `refunded` |

---

## 5. Prosedur Pengujian Lengkap (Midtrans Sandbox)

Lakukan seluruh 16 skenario pengujian berikut pada environment **Sandbox** sebelum dinyatakan siap rilis:

1. **Gateway Tampil di Checkout:** Buka `/checkout/` (Checkout Block) dengan produk digital di keranjang → pastikan **Pembayaran Online (Midtrans Snap)** muncul bersama metode aktif lainnya.
2. **Pembuatan Transaksi Snap:** Isi detail billing, pilih Midtrans Snap, klik **Place Order** → order berstatus `Pending payment` dan browser diarahkan ke halaman Snap / modal Snap.
3. **Alur Snap Redirect / Popup:** Pastikan halaman/modal Snap menampilkan nominal IDR dan detail pelanggan sesuai order WooCommerce.
4. **Pembayaran Sandbox Berhasil:** Selesaikan pembayaran menggunakan **Midtrans Sandbox Payment Simulator** (mis. QRIS / Virtual Account BCA / Gopay Simulator).
5. **Webhook Valid Diterima:** Periksa log Midtrans Dashboard / WooCommerce Logs → webhook mengembalikan HTTP `200` (`status: paid`).
6. **Status Order WooCommerce:** Periksa **WooCommerce → Orders** → order berpindah ke `Completed` (untuk produk virtual + downloadable) atau `Processing`.
7. **Transaction ID & Metadata Tercatat:** Buka detail order di WP Admin → panel **Detail Pembayaran Midtrans** menampilkan `Environment: SANDBOX`, `Midtrans Order ID`, `Transaction ID`, `Metode / Channel`, `Status Midtrans`, dan `Waktu Settlement`.
8. **Idempotensi Webhook Duplikat:** Kirim ulang payload webhook `settlement` yang sama (`Resend` dari Midtrans Dashboard atau `curl`) → endpoint mengembalikan HTTP `200` (`already_processed`) tanpa mencatat order note ganda atau memanggil `payment_complete()` dua kali.
9. **Signature Salah Ditolak:** Kirim POST ke `/wp-json/archondigital-payments/v1/midtrans/notification` dengan `signature_key` acak → harus ditolak HTTP `401` dan status order tidak berubah.
10. **Nominal Tidak Cocok Ditolak:** Kirim POST dengan `gross_amount` berbeda (disertai signature yang dihitung untuk testing atau payload termodifikasi) → ditolak HTTP `400` (`Amount mismatch`) dan status order tidak menjadi paid.
11. **Status `pending` Tidak Dianggap Paid:** Buat order baru dengan Virtual Account tanpa membayar (webhook `pending`) → order tetap `Pending payment` dan tombol download di **My Account → Downloads** belum tersedia.
12. **Status `cancel` dan `expire`:** Batalkan / biarkan kedaluwarsa di simulator Midtrans → webhook memperbarui order ke `Cancelled` dan tidak membuka akses unduhan.
13. **Hak Download Produk Digital:** Setelah `settlement`, login sebagai pembeli dan buka **My Account → Downloads** → file digital dapat diunduh; akses oleh user lain/guest ditolak.
14. **Regresi BACS & Check Payments:** Lakukan checkout dengan **Direct Bank Transfer** / **Check Payments** → tetap berjalan normal sesuai Stage 5.
15. **Regresi Client Portal:** Uji login, Client Brief, Proyek, Pesan, dan Logout di `/client-portal/` → tetap berfungsi tanpa perubahan.
16. **Kompatibilitas HPOS & Checkout Block:** Pastikan WooCommerce HPOS aktif (**WooCommerce → Settings → Advanced → Features → High-performance order storage**) dan seluruh metadata order Midtrans tetap terbaca normal di admin order detail.

---

## 6. Deployment Checklist & Prosedur Beralih ke Production

### Deployment Checklist
- [ ] SSL/HTTPS aktif dan valid pada domain publik (webhook Midtrans menolak HTTP non-TLS atau self-signed certificate).
- [ ] Permalink WordPress menggunakan `Post name` sehingga `/wp-json/archondigital-payments/v1/midtrans/notification` dapat diakses publik (`POST`).
- [ ] Tidak ada Server Key / Client Key yang tersimpan di dalam repository Git (`.env`, `wp-config.php`, maupun `debug.log` dikecualikan oleh `.gitignore`).
- [ ] HPOS dan Cart/Checkout Blocks kompatibel tanpa peringatan di **WooCommerce → Status**.
- [ ] **File download method** pada **WooCommerce → Settings → Products → Downloadable products** diset ke `Force Downloads` (atau `X-Accel-Redirect`).

### Prosedur Beralih dari Sandbox ke Production
1. Siapkan akun Midtrans Production yang telah terverifikasi dan aktifkan metode pembayaran (QRIS, VA, e-Wallet, Kartu).
2. Salin **Production Client Key** dan **Production Server Key** dari Midtrans Dashboard (Production).
3. Perbarui `wp-config.php` (atau pengaturan gateway WooCommerce) dengan kredensial Production.
4. Daftarkan URL webhook produksi pada **Midtrans Dashboard (Production) → Settings → Configuration → Payment Notification URL**:
   `https://<domain-produksi>/wp-json/archondigital-payments/v1/midtrans/notification`
5. Pada **WooCommerce → Settings → Payments → Midtrans Snap (ArchonDigital)**, ubah **Environment Midtrans** menjadi **Production (Live)**, nonaktifkan **Debug Logging** bila tidak diperlukan, dan klik **Save changes**.
6. Lakukan uji transaksi nominal kecil nyata 1 kali untuk memverifikasi alur penuh end-to-end hingga status order `Completed` dan unduhan digital aktif.
