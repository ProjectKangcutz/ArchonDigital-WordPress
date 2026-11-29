# Kebijakan Keamanan & Daftar File Terlarang di Git

Dokumen ini menetapkan standar keamanan wajib untuk pengembangan repository WordPress ArchonDigital dari Tahap 1 hingga produksi.

---

## 1. File yang Dilarang Masuk Git

File dan direktori berikut **tidak boleh** di-commit ke repository publik maupun privat:

1. **WordPress Core:** `wp-admin/`, `wp-includes/`, `wp-load.php`, `wp-settings.php`, `xmlrpc.php`, dan file core lainnya.
2. **Konfigurasi Sensitif:** `wp-config.php`, `wp-config-local.php`, `.env` (kecuali `.env.example` tanpa nilai rahasia).
3. **Kredensial & Kunci API:** Server Key / Client Key Midtrans, kredensial SMTP, token OAuth, file `.key`, `.pem`, `.p12`.
4. **Database & Backup:** Dump `.sql`, `.sql.gz`, `.wpress`, `.zip`, `.bak`.
5. **Data Pengguna & Media:** `wp-content/uploads/` (file client brief, gambar upload admin, invoice PDF yang nantinya dihasilkan sistem).
6. **Cache, Log & File Sementara:** `wp-content/cache/`, `debug.log`, `*.log`, `.vscode/`, `.idea/`, `.DS_Store`, `Thumbs.db`.

---

## 2. Standar Pengkodean Aman WordPress

Setiap kode pada `themes/` dan `plugins/` wajib mematuhi aturan berikut:

- **Direct Access Protection:** Setiap file PHP harus dimulai dengan pengecekan `defined( 'ABSPATH' ) || exit;`.
- **Sanitasi Input:** Bersihkan seluruh input pengguna sebelum diproses (`sanitize_text_field()`, `sanitize_email()`, `absint()`, `sanitize_key()`).
- **Escaping Output:** Escape seluruh output sesuai konteks HTML/atribut/URL (`esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`).
- **Capability Checks:** Seluruh halaman admin dan aksi sensitif wajib memeriksa izin pengguna (`current_user_can( 'manage_options' )` atau capability spesifik).
- **Proteksi CSRF (Nonce):** Setiap form admin/frontend dan request perubahan state wajib memverifikasi nonce (`wp_nonce_field()`, `check_admin_referer()`, `wp_verify_nonce()`).
- **Query Database:** Gunakan API WordPress standar (`WP_Query`, `get_option`, `update_option`). Apabila query `$wpdb` khusus diperlukan, wajib menggunakan `$wpdb->prepare()`.
- **Tanpa Fungsi Deprecated:** Ikuti versi WordPress modern (6.5+) dan PHP 8.1+.

---

## 3. Penanganan Kredensial Payment Gateway (Tahap Lanjutan)

Pada Tahap 1, `archondigital-payments` tidak menyimpan maupun memproses kredensial Midtrans. Pada tahap implementasi pembayaran nanti:
- Kredensial Midtrans harus disuntikkan melalui variabel environment server atau konstanta aman pada `wp-config.php` di luar Git (misalnya `ARCHONDIGITAL_MIDTRANS_SERVER_KEY`).
- Webhook Midtrans wajib memverifikasi `signature_key` menggunakan SHA-512 sebelum mengubah status invoice apa pun.
