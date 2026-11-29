# Panduan Git, Commit, dan Pembaruan Kode

Repository **ArchonDigital-WordPress** dikelola menggunakan Git dan GitHub untuk menyimpan seluruh source code kustom ArchonDigital secara terstruktur dan aman.

---

## 1. Pemeriksaan & Inisialisasi Lokal (Jika Belum Ada `.git`)

Sebelum menjalankan `git init`, selalu periksa apakah direktori repository sudah terhubung ke Git:

```bash
git status
git remote -v
```

Jika direktori belum menjadi repository Git:

```bash
git init -b main
git add .
git status
```

Pastikan pada output `git status` **tidak ada** file WordPress Core, `wp-config.php`, file `.sql`, file `.env` nyata, atau folder `wp-content/uploads/`.

Hubungkan ke remote GitHub `ArchonDigital-WordPress` (ganti `<akun-atau-organisasi>` sesuai akun GitHub Anda):

```bash
git remote add origin https://github.com/<akun-atau-organisasi>/ArchonDigital-WordPress.git
git commit -m "chore: establish ArchonDigital WordPress foundation"
git push -u origin main
```

---

## 2. Alur Branch yang Disarankan

- `main` — Kode stabil yang siap dijalankan/diuji.
- `develop` — Integrasi fitur antar tahap pengembangan (opsional untuk tim).
- `feature/<nama-fitur>` — Pengembangan modul spesifik, misalnya:
  - `feature/stage2-homepage-patterns`
  - `feature/portfolio-cpt`
  - `feature/client-portal-auth`

Contoh membuat branch kerja baru:

```bash
git checkout -b feature/portfolio-cpt
```

---

## 3. Konvensi Pesan Commit

Gunakan format Conventional Commits agar riwayat perubahan mudah diaudit:

- `feat(core): ...` — Penambahan fitur atau modul baru
- `fix(theme): ...` — Perbaikan bug pada theme atau plugin
- `docs: ...` — Pembaruan dokumentasi
- `refactor(portal): ...` — Perbaikan struktur kode tanpa mengubah perilaku
- `chore: ...` — Pembaruan konfigurasi repository, `.gitignore`, atau tooling

---

## 4. Checklist Sebelum Melakukan Commit & Push

1. Jalankan `git status` dan `git diff --staged` untuk memastikan tidak ada secret, token, atau file backup yang terbawa.
2. Pastikan seluruh perubahan kode PHP lolos pemeriksaan sintaks (`php -l`) dan telah diuji pada WordPress lokal di Laragon (`http://archondigital.test/`).
3. Jangan pernah melakukan `git add -f` pada file yang sengaja diblokir oleh `.gitignore`.
