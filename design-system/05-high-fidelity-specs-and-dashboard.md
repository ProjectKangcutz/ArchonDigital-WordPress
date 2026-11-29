# Spesifikasi High-Fidelity Desktop, Mobile & Client Dashboard

Dokumen ini melengkapi wireframe dengan spesifikasi visual *high-fidelity* (kombinasi warna section, grid pasti, ukuran tipografi, radius, elevasi) serta rancangan fungsional **Client Dashboard** yang bebas dari gaya marketing.

---

## 1. Spesifikasi High-Fidelity Desktop (`1440px`)

### A. Ritme Kontras Dark / Light Homepage
1. **Top Navigation Bar:** Latar `#FFFFFF`, border bawah `1px solid #D8E2EE`, tinggi `72px`, wordmark `#10243B` Manrope `800`.
2. **Hero Section (`#0B1726`):** Padding `88px 32px`, grid 12 kolom (`gap: 48px`, `items-center`). Teks H1 `#FFFFFF` `56px` Manrope `800`, subteks `#CBD5E1` `18px` Inter, tombol utama `#29D5E8` teks `#0B1726`, tombol sekunder outline `#334E6E` teks `#FFFFFF`. Kolom kanan menampilkan visual `16:9` berborder `1px solid #1E3552` radius `12px`.
3. **Services Overview (`#FFFFFF`):** Padding `96px 32px`. Header seksi rata kiri (`max-width: 640px`). Bento/List grid asimetris 7 layanan: 2 layanan unggulan (`Website UMKM & Landing Page` dan `Sistem Web Custom`) memakai span lebih lebar pada baris pertama, diikuti 5 layanan lain dalam grid 3/2 kolom dengan border `1px solid #D8E2EE`, latar `#FFFFFF`, hover border `#10243B`.
4. **Workflow (`#F3F6FA`):** 4 kolom bernomor `01`–`04` memakai angka tabular `#0A7E8C`, garis penghubung tipis `#D8E2EE`.
5. **Portfolio Showcase (`#FFFFFF`):** Filter button group latar `#F3F6FA`, tab aktif `#FFFFFF` + border `#D8E2EE`. Grid 3 kolom, setiap card `border: 1px solid #D8E2EE`, `radius: 8px`, gambar `4:3`, label eksplisit **Demo** atau **Concept**.
6. **Technical Approach (`#10243B`):** 2x2 grid di atas `#132942` dengan border `#1E3552`, fokus pada arsitektur kode bersih, performa, keamanan, dan transparansi proyek.
7. **Digital Products Preview (`#F3F6FA`):** 3 kolom card produk dengan informasi lisensi ringkas.
8. **Articles & FAQ (`#FFFFFF`):** 3 card artikel terbaru (tanpa kapsul tag) diikuti FAQ accordion lebar `840px`.
9. **Closing CTA & Footer (`#0B1726`):** Blok CTA terpusat dengan tombol `#29D5E8`, dipisahkan oleh border `1px solid #1E3552` menuju Footer 4 kolom.

### B. Halaman Interior (Services, Portfolio, Pricing, Articles, Products, Client Brief, Contact)
- Seluruh halaman interior memakai **Page Header** latar `#F3F6FA` (`padding: 48px 32px`, border bawah `1px solid #D8E2EE`) agar konsisten, cepat dimindai, dan langsung menampilkan Breadcrumb + H1 + pengantar singkat.
- **Pricing:** Kartu paket memakai latar `#FFFFFF`, border `#D8E2EE`; paket rekomendasi hanya dibedakan dengan border `#10243B` (2px) dan label `Rekomendasi` yang tenang — tanpa warna neon mencolok. Nilai harga diberi keterangan **Estimasi — Belum Final**.

---

## 2. Spesifikasi High-Fidelity Mobile (`390px`, `< 768px`)

- **Header:** Tinggi `60px`, padding `0 16px`, wordmark `18px` + hamburger `48 × 48px`. Tidak ada baris pengumuman sticky di atas header sehingga area sticky selalu $< 10\%$ tinggi layar.
- **Hero Mobile:** Teks muncul paling atas (`padding: 48px 16px`), H1 `36px` (`line-height: 1.15`), CTA full-width `min-height: 48px`, visual `16:9` di bawah CTA.
- **Grid & Cards:** Semua grid berubah menjadi 1 kolom (`gap: 16px`, card padding `20px`).
- **Filter & Tab Horizontal:** Bar kategori pada Portfolio, Articles, dan Products menggunakan `overflow-x: auto` dengan tombol `white-space: nowrap`, tinggi minimum `48px` di mobile (`44px` di desktop).
- **Forms (Brief & Contact):** Input `min-height: 48px` di mobile (`44px` di desktop), font `16px` (mencegah auto-zoom iOS Safari), label jelas di atas input, tombol kirim lebar penuh `min-height: 48px`.

---

## 3. Rancangan Fungsional Client Dashboard

Dashboard dirancang sebagai **workspace operasional** (bukan landing page marketing):
- **Palet Dashboard:** Canvas utama `#F3F6FA`, panel & kartu data `#FFFFFF`, border `1px solid #D8E2EE`, sidebar `#FFFFFF` dengan item aktif latar `#F3F6FA` dan teks `#10243B` `font-weight: 600` (aksen indikator `#0A7E8C`).
- **7 Area Fungsional Wajib:**
  1. **Ringkasan Akun:** 4 KPI ringkas (`Pesanan Aktif`, `Proyek Berjalan`, `Invoice Terbuka`, `Pesan Baru`) memakai angka `tabular-nums`, ditambah panel proyek aktif terakhir.
  2. **Ringkasan Pesanan:** Tabel pesanan layanan/produk dengan ID pesanan, nama layanan, tanggal, status, dan aksi detail.
  3. **Status Proyek:** Daftar milestone pengerjaan (`Brief Diterima` → `Desain` → `Pengembangan` → `Pengujian` → `Selesai`) beserta tanggal pembaruan dan tautan pratinjau staging bila tersedia.
  4. **Invoice & Pembayaran:** Tabel nomor invoice, tanggal jatuh tempo, nominal (`tabular-nums`), status (`Lunas` / `Menunggu Pembayaran`), dan tombol `Detail Invoice` (siap diintegrasikan ke Midtrans pada Tahap 3+).
  5. **Pesan (Komunikasi Admin):** Daftar percakapan per proyek/tiket dan jendela pesan kronologis dengan input balasan bersih.
  6. **Notifikasi:** Daftar pembaruan status proyek, invoice terbit, dan balasan admin dengan tombol `Tandai dibaca`.
  7. **Profil & Pengaturan Akun:** Form pembaruan nama, email, perusahaan/UMKM, nomor WhatsApp, dan perubahan kata sandi.
- **Navigasi Mobile Dashboard:** Header top-bar `56px` berisi judul seksi aktif + tombol `Menu Portal` yang membuka drawer 7 menu dashboard secara penuh.
