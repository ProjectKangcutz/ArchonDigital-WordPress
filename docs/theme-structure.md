# Struktur Custom Block Theme (`archondigital-theme`)

`archondigital-theme` adalah WordPress Block Theme murni yang mendukung Full Site Editing (FSE) dan Gutenberg secara native tanpa ketergantungan pada page builder eksternal.

## 1. Struktur Direktori

```text
themes/archondigital-theme/
├── style.css                   # Metadata resmi WordPress theme & utilitas dasar
├── theme.json                  # Konfigurasi global FSE (palet warna, tipografi, layout, spacing)
├── functions.php               # Setup theme support, enqueue aset, registrasi kategori pattern
├── templates/
│   ├── index.html              # Template arsip/fallback utama
│   ├── page.html               # Template halaman statis
│   ├── single.html             # Template artikel/posting tunggal
│   └── 404.html                # Template halaman tidak ditemukan
├── parts/
│   ├── header.html             # Template part header responsif
│   └── footer.html             # Template part footer responsif
├── patterns/
│   └── foundation-section.php  # Pola blok struktural dasar untuk uji tata letak FSE
├── assets/
│   ├── css/
│   │   └── theme.css           # Stylesheet tambahan untuk aksesibilitas & penyempurnaan responsif
│   ├── js/
│   │   └── theme.js            # Script frontend ringan tanpa jQuery
│   └── images/
│       └── .gitkeep            # Direktori aset gambar theme
└── languages/
    └── archondigital-theme.pot # Template translasi Gettext
```

---

## 2. Konfigurasi `theme.json`

`theme.json` menggunakan skema **versi 3** (kompatibel dengan WordPress 6.6+) dan mendefinisikan:

### Palet Warna
- `navy` (`#10243B`) — Archon Navy
- `cyan` (`#29D5E8`) — Archon Cyan
- `white` (`#FFFFFF`) — Pure White
- `surface` (`#F3F6FA`) — Light Surface
- `navy-deep` (`#0B1929`) — Variasi gelap untuk kontras tambahan
- `slate` (`#475569`) — Warna teks sekunder
- `border` (`#D8E2EE`) — Warna garis pembatas halus

### Tipografi
- **Manrope** (`--wp--preset--font-family--manrope`) diterapkan ke seluruh elemen heading (`h1`–`h6`).
- **Inter** (`--wp--preset--font-family--inter`) diterapkan sebagai font body default.
- Skala ukuran font responsif menggunakan `clamp()` untuk menjaga keterbacaan di desktop maupun perangkat mobile.

### Layout & Spacing
- `contentSize`: `1120px`
- `wideSize`: `1280px`
- Skala jarak terstruktur (`2xs` hingga `2xl`) dan border radius standar.

---

## 3. Prinsip Pengembangan Lanjutan (Tahap 2)

- Seluruh desain halaman utama dan halaman konten pada Tahap 2 dibangun menggunakan blok Gutenberg, `patterns/`, dan `templates/` agar klien maupun admin dapat melakukan penyuntingan melalui Site Editor.
- Jangan menambahkan ketergantungan pada Elementor, WPBakery, atau library CSS berat yang bertentangan dengan `theme.json`.
