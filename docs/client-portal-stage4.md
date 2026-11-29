# Dokumentasi Teknis Tahap 4 — Client Portal & Client Brief ArchonDigital

Dokumen ini menjelaskan arsitektur, struktur basis data, alur autentikasi, Client Brief, permintaan layanan, tracking proyek, komunikasi dua arah, notifikasi, keamanan, integrasi halaman publik, dan panduan pengujian lokal untuk plugin `plugins/archondigital-client-portal/` (versi `0.4.0`).

---

## 1. Tujuan & Batas Ruang Lingkup Tahap 4

Plugin `archondigital-client-portal` menyediakan sistem backend dan antarmuka frontend/admin native WordPress untuk interaksi pelanggan ArchonDigital:
- Registrasi akun pelanggan baru, verifikasi email berbasis token kriptografis, login/logout, serta lupa dan atur ulang kata sandi berbasis WordPress native.
- Pengisian **Client Brief** untuk pengguna login maupun tamu (*guest*), termasuk nomor referensi unik (`BRF-YYYYMMDD-XXXXXX`), validasi server-side, pencegahan duplikasi (*idempotency token*), dan klaim brief tamu melalui pembuktian kepemilikan email.
- **Dashboard Client Portal** terproteksi dengan kontrol kepemilikan ketat dan *empty states* informatif (tanpa data fiktif/demo pelanggan).
- **Permintaan Layanan** (7 status), **Tracking Proyek** (*read-only* bagi klien dengan progres `0–100%` dan log pembaruan), **Komunikasi Dua Arah** klien-admin tanpa upload file, serta **Notifikasi** internal & email non-blocking.

**Di luar ruang lingkup Tahap 4 (tidak diubah/ditambahkan):**
- Transaksi pembayaran, checkout, invoice finansial, atau integrasi Midtrans (disiapkan pada tahap `archondigital-payments`).
- Upload file/lampiran dalam fitur pesan.
- Modifikasi pada `themes/archondigital-theme/`, `design-system/`, `src/`, `plugins/archondigital-payments/`, atau `plugins/archondigital-core/`.

---

## 2. Arsitektur Modular (`plugins/archondigital-client-portal/src/`)

Seluruh kelas dimuat menggunakan PSR-4 *autoloader* (`ArchonDigital\ClientPortal\*` -> `src/*.php`):

| Namespace / Kelas | Tanggung Jawab |
| :--- | :--- |
| `Plugin` | Container utama bootstrap modul, migrasi skema, peran, integrasi halaman, REST API, dan admin. |
| `Database\Schema` | Definisi 6 custom table SQL (`ad_*`) kompatibel dengan `dbDelta()`. |
| `Database\Migrator` | Instalasi tabel saat aktivasi dan pemeriksaan otomatis versi skema (`maybe_upgrade()`). |
| `Security\Roles` | Peran khusus `archondigital_client`, 6 *capabilities* portal, proteksi `wp-admin`, dan penyembunyian *admin bar* untuk klien. |
| `Security\RateLimiter` | Pembatasan laju permintaan (*transient throttling*) dan validasi *honeypot* anti-bot. |
| `Support\PortalHelpers` | Pencarian permalink dinamis `/client-portal/` & `/client-brief/`, katalog layanan/anggaran/timeline/status, utilitas URL/tanggal/flash/email aman. |
| `Repositories\*Repository` | Akses data berbasis *prepared SQL* (`$wpdb->prepare()`, `$wpdb->insert()`, `$wpdb->update()`) untuk Brief, Service Request, Project, Message, dan Notification. |
| `Modules\AuthModule` | Registrasi, verifikasi email SHA-256, login, logout, reset kata sandi WP native, edit profil, dan ganti kata sandi. |
| `Modules\BriefModule` | Formulir & pemrosesan Client Brief (login & guest) serta alur klaim brief tamu 2 langkah. |
| `Modules\ServiceOrderModule` | Pembuatan Permintaan Layanan dari Brief milik klien dan pengiriman informasi tambahan (`need_more_info`). |
| `Modules\ProjectModule` | Akses proyek dan riwayat pembaruan proyek khusus milik klien (*read-only*). |
| `Modules\CommunicationModule` | Pengiriman pesan dua arah per entitas (`brief`, `request`, `project`) dan penandaan status baca. |
| `Modules\NotificationModule` | Generator notifikasi dashboard untuk 5 jenis event utama + pengiriman `wp_mail()` non-blocking. |
| `Modules\DashboardModule` | Orkestrasi tampilan guest (`Views\AuthViews`) vs dashboard terproteksi (`Views\DashboardViews`). |
| `Integration\PageIntegration` | Shortcode, Gutenberg Dynamic Block, enqueue aset kondisional, dan *pattern bridge* non-invasif ke halaman `/client-brief/` dan `/client-portal/`. |
| `Api\PortalRestController` | Endpoint REST terproteksi `archondigital-portal/v1` (seluruhnya mewajibkan autentikasi & kepemilikan). |
| `Admin\PortalAdminPage` | Konsol manajemen WordPress Admin 6 tab (`Ringkasan`, `Client Brief`, `Permintaan Layanan`, `Proyek`, `Pesan`, `Klien & Pengaturan`). |
| `Admin\AdminActionHandler` | Pemrosesan aksi admin terproteksi `ad_portal_manage` + nonce (`check_admin_referer`). |

---

## 3. Skema Basis Data & Siklus Hidup Data

### Daftar 6 Custom Table (`{$wpdb->prefix}ad_*`)
1. **`ad_client_briefs`** — Menyimpan pengajuan Client Brief (login & guest), `reference_code` unik (`BRF-...`), kontak, layanan, tujuan, fitur, estimasi anggaran & timeline, persetujuan privasi, status (`submitted`, `under_review`, `need_more_info`, `approved`, `rejected`, `converted`), `admin_notes`, `claim_token_hash`, `claim_token_expires_at`, dan `idempotency_key`.
2. **`ad_service_requests`** — Permintaan layanan resmi (`REQ-...`) yang ditautkan ke `brief_id` dan `user_id` pemilik, mendukung 7 status (`submitted`, `under_review`, `need_more_info`, `quoted`, `approved`, `rejected`, `converted_to_project`) serta riwayat `additional_info` dari klien.
3. **`ad_projects`** — Data proyek aktif/selesai (`PRJ-...`) yang tertaut ke `user_id`, opsional `request_id`/`brief_id`, `status` (6 status: `planning`, `in_progress`, `review`, `revision`, `completed`, `on_hold`), `progress` (`0–100`), `start_date`, `target_date`, dan `staging_url`.
4. **`ad_project_updates`** — Log kronologis perubahan status/progres proyek dan catatan admin.
5. **`ad_messages`** — Percakapan dua arah per `context_type` (`brief` | `request` | `project`) dan `context_id`, lengkap dengan `owner_user_id`, `sender_role` (`client` | `admin`), dan status baca (`is_read_by_client`, `is_read_by_admin`, `read_at`).
6. **`ad_notifications`** — Notifikasi internal dashboard per pengguna untuk seluruh event penting beserta status `is_read`.

### Kebijakan Upgrade, Deaktivasi, & Uninstall
- **Aktivasi (`Activator::activate`)**: Menjalankan `Roles::ensure_roles()` dan `Migrator::install()` (`dbDelta()`) serta menyimpan opsi `archondigital_portal_db_version = '1.0.0'`.
- **Upgrade Otomatis**: Hook `init` memanggil `Migrator::maybe_upgrade()` apabila versi DB atau versi plugin berubah.
- **Deaktivasi (`Deactivator::deactivate`)**: Hanya memanggil `flush_rewrite_rules()` — **tidak menghapus data pelanggan maupun tabel**.
- **Uninstall (`uninstall.php`)**: Secara default **tetap mempertahankan data bisnis pelanggan**. Tabel `ad_*` dan metadata pengguna `_ad_*` hanya dihapus apabila admin secara eksplisit mencentang opsi retensi penghapusan (`archondigital_portal_delete_data_on_uninstall = 'yes'`) pada tab *Klien & Pengaturan*.

---

## 4. Peran, Kapabilitas & Kontrol Akses

- **Peran Pelanggan:** `archondigital_client` (*ArchonDigital Client*)
  - Hanya memiliki kapabilitas: `read`, `ad_portal_access`, `ad_portal_submit_brief`, `ad_portal_manage_own_requests`, `ad_portal_view_own_projects`, dan `ad_portal_send_messages`.
  - **Tidak memiliki kapabilitas admin** (`manage_options`, `edit_posts`, dll.).
  - Jika login mencoba membuka `/wp-admin/`, `Roles::restrict_client_wp_admin()` otomatis mengarahkan ke halaman Client Portal; *admin bar* WordPress juga disembunyikan.
- **Kapabilitas Admin:** `ad_portal_manage` otomatis diberikan kepada peran `administrator` untuk mengakses konsol admin Client Portal dan mengelola seluruh entitas.

---

## 5. Integrasi Halaman Publik & REST API

### Halaman Publik
- **Shortcodes:** `[archondigital_client_brief]` dan `[archondigital_client_portal]`
- **Dynamic Gutenberg Blocks:** `archondigital/client-brief` dan `archondigital/client-portal`
- **Bridge Pattern Theme (Tanpa Mengubah File Theme):**
  Filter `render_block` pada `PageIntegration::bridge_theme_patterns()` otomatis menggantikan `core/pattern` dengan slug `archondigital-theme/client-brief-preview` (pada `/client-brief/`) dan `archondigital-theme/client-portal-placeholder` (pada `/client-portal/`) menjadi antarmuka backend Client Brief dan Client Portal yang aktif.
- Aset frontend (`assets/css/portal.css` dan `assets/js/portal.js`) hanya di-enqueue pada halaman portal/brief.

### Endpoint REST Terproteksi (`archondigital-portal/v1`)
Seluruh endpoint menerapkan `permission_callback` terautentikasi + pemeriksaan kepemilikan data (tidak ada endpoint publik untuk data pelanggan):
- `GET /wp-json/archondigital-portal/v1/summary` — Ringkasan counter milik pengguna login.
- `POST /wp-json/archondigital-portal/v1/notifications/(?P<id>\d+)/read` — Menandai notifikasi milik sendiri telah dibaca.
- `GET /wp-json/archondigital-portal/v1/projects/(?P<id>\d+)` — Detail proyek milik sendiri (atau admin).
- `GET /wp-json/archondigital-portal/v1/requests/(?P<id>\d+)` — Detail permintaan layanan milik sendiri (atau admin).

---

## 6. Alur Fungsional Utama

### A. Registrasi, Verifikasi Email, & Pemulihan Kata Sandi
1. Pendaftaran melalui formulir portal memvalidasi nama, format email, kekuatan kata sandi (minimal 10 karakter kombinasi huruf & angka), persetujuan privasi, pencegahan duplikasi email tanpa membocorkan akun terdaftar, *honeypot*, dan *rate limiting*.
2. Akun dibuat dengan role `archondigital_client` dan metadata `_ad_email_verified = '0'`. Token verifikasi acak (`random_bytes(32)`) disimpan sebagai hash SHA-256 (`_ad_email_verify_token_hash`) dengan masa berlaku 24 jam.
3. Filter `authenticate` menolak login (baik via portal maupun `wp-login.php`) apabila `_ad_email_verified === '0'`.
4. Apabila email gagal dikirim (misalnya pada server lokal tanpa SMTP), kegagalan `wp_mail()` tidak menghapus akun; pengguna diberi pemberitahuan jujur, dapat menggunakan form kirim ulang, atau admin dapat melakukan **Verifikasi Manual** pada menu Admin -> Client Portal -> Klien & Pengaturan untuk keperluan pengujian lokal Laragon.
5. Lupa dan reset kata sandi menggunakan `retrieve_password()`, `check_password_reset_key()`, dan `reset_password()` bawaan WordPress dengan tautan reset mengarah kembali ke halaman `/client-portal/?auth=reset`.

### B. Client Brief & Klaim Pengajuan Tamu
1. Pengguna login maupun tamu dapat mengisi Client Brief dengan 9 pilihan layanan (`Landing Page`, `Company Profile`, `Website UMKM`, `E-commerce`, `Custom Web Application`, `SEO Optimization`, `VPS dan Server Management`, `Digital Automation`, `Other`).
2. Server memvalidasi seluruh field wajib, URL referensi opsional (`http`/`https`), dan mengecek `idempotency_token` guna mencegah penyimpanan ganda bila terjadi *double click* atau *refresh*.
3. Untuk pengajuan tamu (`user_id = NULL`), sistem membuat `claim_token_hash` (SHA-256, berlaku 7 hari) dan mengirim nomor referensi beserta tautan klaim ke email pengaju.
4. **Klaim Brief Tamu Aman:** Brief tamu **tidak pernah otomatis ditautkan hanya karena email sama**. Klien harus masuk dengan akun yang sudah terverifikasi emailnya lalu mengeksekusi proses klaim 2 langkah di tab *Klaim Brief Tamu* dengan mencocokkan nomor referensi, email terverifikasi, dan token verifikasi klaim (`hash_equals()`).

### C. Permintaan Layanan, Proyek, Pesan, & Notifikasi
- **Permintaan Layanan:** Klien membuat permintaan dari Client Brief miliknya. Ketika admin mengubah status menjadi `Need More Information`, formulir *Kirim Informasi Tambahan* muncul khusus pada item terkait. Admin dapat mengonversi permintaan menjadi proyek (`Converted to Project`).
- **Proyek:** Klien hanya melihat proyek miliknya beserta progres (`0–100%`), tanggal mulai/target, tautan staging opsional, dan log pembaruan proyek (*read-only*).
- **Komunikasi Dua Arah:** Thread pesan terikat pada konteks `brief`, `request`, atau `project` milik klien dengan pelacakan status baca admin dan klien.
- **Notifikasi:** 5 event (`brief_submitted`, perubahan status brief/request, `info_requested`, `new_message`, `project_created`/`project_status_changed`) tersimpan di `ad_notifications` dan memicu email non-blocking.

---

## 7. Panduan Pengujian Lokal di Laragon

1. Jalankan Laragon dan buka situs lokal WordPress (`http://archondigital.test/`).
2. Masuk ke **WP Admin -> Plugins**, aktifkan (atau nonaktifkan lalu aktifkan ulang jika sebelumnya versi 0.1.0 sudah aktif) **ArchonDigital Client Portal** agar tabel `wp_ad_*` dan role `archondigital_client` terpasang.
3. Pastikan halaman publik dengan slug `client-brief` (template `page-client-brief`) dan `client-portal` (template `page-client-portal`) berstatus **Published**.
4. **Uji Guest Brief + Klaim:**
   - Buka `/client-brief/` dalam mode incognito, isi brief dan catat kode referensi `BRF-...`.
   - Daftar akun baru di `/client-portal/?auth=register` memakai email yang sama.
   - Jika Laragon belum memakai Mailpit/SMTP, buka **WP Admin -> ArchonDigital -> Client Portal -> Klien & Pengaturan**, klik **Verifikasi Manual** pada user uji, atau gunakan Mailpit Laragon untuk mengeklik tautan verifikasi & klaim.
   - Login ke `/client-portal/`, klaim brief tamu pada tab **Klaim Brief Tamu**, lalu buat **Permintaan Layanan**.
5. **Uji Siklus Admin <-> Klien:**
   - Di WP Admin Client Portal, ubah status permintaan menjadi *Need More Information*, lalu pastikan klien bisa mengirim balasan *Informasi Tambahan*.
   - Konversi permintaan menjadi proyek, perbarui progres (`50%`) + catatan, kirim pesan balasan admin, lalu verifikasi seluruh pembaruan, notifikasi, dan progres tampil di Dashboard Klien.
6. **Uji Isolasi Keamanan (IDOR):**
   - Buat akun klien kedua dan pastikan tidak bisa melihat brief/request/project/pesan milik akun klien pertama (baik via UI maupun via endpoint REST `/wp-json/archondigital-portal/v1/projects/{id}`).
