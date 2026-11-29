# Panduan Instalasi & Sinkronisasi Lokal di Laragon

Panduan ini menjelaskan cara menghubungkan source code repository **ArchonDigital-WordPress** ke instalasi WordPress lokal di Laragon tanpa mencampurkan WordPress Core ke dalam Git.

---

## 1. Spesifikasi Lingkungan Lokal

- **Direktori WordPress lokal:** `C:\laragon\www\archondigital`
- **URL lokal:** `http://archondigital.test/`
- **Database lokal yang digunakan:** `archondigital` *(gunakan database yang sudah tersedia di MySQL Laragon)*
- **Target folder repository lokal:** `C:\laragon\repos\archondigital-wp`
- **Prasyarat software:** Laragon dengan PHP `8.1+`, MySQL/MariaDB, Git for Windows, dan WP-CLI (opsional)

---

## 2. Verifikasi WordPress & Database Lokal di Laragon

1. Jalankan **Laragon** lalu klik **Start All** agar Apache/Nginx dan MySQL aktif.
2. Pastikan database `archondigital` sudah tersedia di MySQL Laragon (dapat diperiksa melalui HeidiSQL, phpMyAdmin, atau terminal MySQL dengan `SHOW DATABASES LIKE 'archondigital';`).
3. Pastikan instalasi WordPress baru berada di `C:\laragon\www\archondigital\` dan `wp-config.php` lokal terhubung ke database `archondigital`, serta situs dapat dibuka melalui `http://archondigital.test/`.
4. Gunakan [`docs/examples/wp-config-local.example.php`](examples/wp-config-local.example.php) sebagai referensi pengaturan `WP_DEBUG`, `WP_DEBUG_LOG`, dan `WP_ENVIRONMENT_TYPE` pada `wp-config.php` lokal Anda (jangan pernah commit `wp-config.php` ke Git).

---

## 3. Clone Repository Git Terpisah

Simpan repository Git terpisah dari direktori `www` ke `C:\laragon\repos\archondigital-wp`:

```cmd
git clone https://github.com/<akun-atau-organisasi>/ArchonDigital-WordPress.git C:\laragon\repos\archondigital-wp
```

Folder `C:\laragon\repos\archondigital-wp` berisi:
- `themes/archondigital-theme`
- `plugins/archondigital-core`
- `plugins/archondigital-client-portal`
- `plugins/archondigital-payments`

---

## 4. Menghubungkan Repository ke WordPress Lokal (Windows Junction)

Buka **Command Prompt (cmd)** atau **Laragon Terminal**, lalu jalankan perintah `mklink /J` berikut:

```cmd
mklink /J "C:\laragon\www\archondigital\wp-content\themes\archondigital-theme" "C:\laragon\repos\archondigital-wp\themes\archondigital-theme"

mklink /J "C:\laragon\www\archondigital\wp-content\plugins\archondigital-core" "C:\laragon\repos\archondigital-wp\plugins\archondigital-core"

mklink /J "C:\laragon\www\archondigital\wp-content\plugins\archondigital-client-portal" "C:\laragon\repos\archondigital-wp\plugins\archondigital-client-portal"

mklink /J "C:\laragon\www\archondigital\wp-content\plugins\archondigital-payments" "C:\laragon\repos\archondigital-wp\plugins\archondigital-payments"
```

Dengan junction ini, WordPress di `http://archondigital.test/` langsung membaca kode terbaru dari repository Git Anda tanpa menyalin WordPress Core ke dalam repository.

---

## 5. Mengaktifkan Theme dan Plugin

### Melalui WordPress Admin (`http://archondigital.test/wp-admin`)
1. Masuk ke **Appearance > Themes**, cari **ArchonDigital Theme**, lalu klik **Activate**.
2. Masuk ke **Plugins > Installed Plugins**, lalu aktifkan satu per satu:
   - **ArchonDigital Core**
   - **ArchonDigital Client Portal**
   - **ArchonDigital Payments**

### Melalui WP-CLI (di `C:\laragon\www\archondigital\`)
```bash
wp theme activate archondigital-theme
wp plugin activate archondigital-core archondigital-client-portal archondigital-payments
wp theme status
wp plugin status
```

---

## 6. Pemeriksaan PHP & Checklist Pengujian Lokal

1. Jalankan pemeriksaan sintaks PHP pada seluruh file `.php` di `C:\laragon\repos\archondigital-wp` menggunakan PowerShell:
   ```powershell
   Get-ChildItem -Path themes,plugins -Filter *.php -Recurse | ForEach-Object { php -l $_.FullName }
   ```
2. Periksa koneksi database `archondigital` (`wp db check` jika memakai WP-CLI).
3. Aktifkan **ArchonDigital Theme** dan uji halaman depan (`http://archondigital.test/`), halaman 404 (`/halaman-tidak-ada`), halaman sample page, serta satu posting blog.
4. Buka **Appearance > Editor** (Full Site Editing) dan pastikan template `index`, `page`, `single`, `404`, serta parts `header` dan `footer` termuat tanpa error.
5. Uji aktivasi dan deaktivasi ketiga plugin (`archondigital-core`, `archondigital-client-portal`, `archondigital-payments`) dalam urutan berbeda.
6. Pastikan `C:\laragon\www\archondigital\wp-content\debug.log` tidak mencatat PHP Fatal Error, Warning, atau Notice.
