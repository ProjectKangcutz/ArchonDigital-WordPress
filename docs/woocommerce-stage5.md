# Dokumentasi Teknis Tahap 5 — WooCommerce & Produk Digital ArchonDigital

Dokumen ini menjelaskan arsitektur integrasi WooCommerce resmi pada custom Block Theme `archondigital-theme` dan plugin `archondigital-core` untuk penjualan produk digital ArchonDigital, sekaligus menjaga pemisahan penuh dari sistem layanan `archondigital-client-portal` dan menunda integrasi pembayaran online Midtrans hingga Tahap 6.

---

## 1. Arsitektur Integrasi

WooCommerce berfungsi sebagai **satu-satunya sumber data dan pengelola transaksi** untuk produk digital:
- **Produk Digital & Variasi Lisensi:** CPT `product` & `product_variation` bawaan WooCommerce beserta taksonomi `product_cat` dan `product_tag`.
- **Keranjang, Checkout, Pesanan & Hak Unduhan:** Dikelola penuh oleh WooCommerce (`WC_Cart`, `WC_Checkout`, `WC_Order` / HPOS, dan sistem download authorization bawaan WooCommerce).
- **Tidak ada tabel order/cart kedua:** Tidak ada tabel keranjang, checkout, maupun pesanan baru di database Client Portal maupun Core.

### Pemisahan Tanggung Jawab Antarkomponen

| Sistem | Tanggung Jawab | Lokasi |
| :--- | :--- | :--- |
| **WooCommerce Store** | Produk digital, variasi lisensi, kategori, keranjang, checkout, pesanan toko, hak akses & unduhan file digital | Plugin resmi `woocommerce` + integrasi `themes/archondigital-theme/` & `plugins/archondigital-core/` |
| **Client Portal** | Registrasi & verifikasi klien, Client Brief, Permintaan Layanan (`ad_service_requests`), Proyek (`ad_projects`), Pesan 2 arah, Notifikasi | `plugins/archondigital-client-portal/` |
| **Payments (Tahap 6)** | Gateway Midtrans Snap/Core API & webhook pembayaran online (belum diintegrasikan pada Tahap 5) | `plugins/archondigital-payments/` |

---

## 2. Daftar File yang Diubah & Ditambahkan

### Plugin `plugins/archondigital-core/`
- **Baru:** `src/WooCommerce/WooCommerceModule.php` — Deklarasi kompatibilitas HPOS (`custom_order_tables`) dan Cart/Checkout Blocks (`cart_checkout_blocks`), perlindungan role `archondigital_client` saat WooCommerce memperbarui role `customer`, pencegahan publikasi produk tanpa judul (`/product/no-title/`) melalui filter `wp_insert_post_data` + admin notice serta penyaringan produk `no-title` dari daftar katalog publik tanpa mengubah data DB yang sudah ada, field metadata produk digital administrator (`_ad_product_version`, `_ad_product_compatibility`, `_ad_product_file_format`, `_ad_product_license_note`, `_ad_product_demo_url`), notice status Tahap 5 pada Checkout, dan tautan jembatan Akun Toko ↔ Client Portal pada My Account Dashboard.
- **Diperbarui:** `src/Plugin.php` — Mendaftarkan `WooCommerceModule`.
- **Diperbarui:** `src/Admin/AdminMenu.php` — Menampilkan diagnostik status WooCommerce, halaman Shop/Cart/Checkout/My Account, jumlah produk terpublikasi, dan daftar metode pembayaran aktif.

### Theme `themes/archondigital-theme/`
- **Baru:** `inc/woocommerce.php` — Integrasi hook WooCommerce Block Theme (registrasi metadata `default_template_types` & normalisasi `WP_Block_Template` agar `single-product` dikenali Site Editor untuk post type `product`, menghapus nested `<main>` dan sidebar klasik, menjaga satu `<h1>` per halaman, filter sorting termasuk `relevance`, struktur kartu produk dengan tombol **Lihat Detail** dan **Add to Cart**, empty state informatif, blok **Informasi Produk Digital** pada halaman detail produk dengan guard anti-duplikasi, fallback `alt` gambar, serta AJAX header cart fragment).
- **Baru:** `assets/css/woocommerce.css` — Styling katalog grid responsif (1/2/3 kolom), kartu produk, blockified Single Product (`woocommerce/breadcrumbs`, `woocommerce/product-image-gallery`, `woocommerce/product-price`, `woocommerce/add-to-cart-form`, `woocommerce/product-meta`, `woocommerce/product-details`, produk terkait), Cart & Checkout (klasik maupun WooCommerce Blocks), serta My Account & Downloads sesuai Design System (`#10243B`, `#29D5E8`, `#F3F6FA`, Manrope, Inter, JetBrains Mono, touch target 44px desktop / 48px mobile).
- **Baru:** `patterns/wc-shop-header.php`, `patterns/wc-shop-toolbar.php`, `patterns/wc-single-header.php`, `patterns/wc-single-purchase-status.php`, `patterns/wc-single-digital-specs.php`, `patterns/wc-related-products.php`.
- **Baru:** `templates/archive-product.html`, `templates/taxonomy-product_cat.html`, `templates/taxonomy-product_tag.html`, `templates/product-search-results.html`, `templates/single-product.html` (menggunakan WooCommerce Single Product Blocks native dengan Product Hero, Purchase Card, Tab Informasi + Spesifikasi Digital, dan Related Products), `templates/page-cart.html`, `templates/page-checkout.html`, `templates/page-store.html`.
- **Diperbarui:** `functions.php` — Menambahkan `add_theme_support( 'woocommerce' )`, dukungan galeri (`wc-product-gallery-zoom`, `wc-product-gallery-lightbox`, `wc-product-gallery-slider`), dan memuat `inc/woocommerce.php`.
- **Diperbarui:** `theme.json` — Mendaftarkan custom template `page-store` dan memperbarui label `page-products`.
- **Diperbarui:** `patterns/products-catalog.php` & `patterns/products-preview.php` — Menghapus seluruh produk contoh dan tombol lisensi visual statis; digantikan query produk nyata WooCommerce atau empty state informatif.
- **Diperbarui:** `patterns/header-default.php` & `patterns/footer-default.php` — Menambahkan ikon + counter Keranjang real-time pada header serta tautan Keranjang/Akun pada footer ketika WooCommerce aktif.
- **Diperbarui:** `assets/js/theme.js` — Menghapus fungsi preview lisensi statis yang tidak terhubung ke WooCommerce.

### Dokumentasi
- **Baru:** `docs/woocommerce-stage5.md`

---

## 3. Dependency WooCommerce

- Membutuhkan plugin resmi **WooCommerce** (disarankan versi 8.5+ / 9.x+) terinstal dan aktif di instalasi WordPress.
- Seluruh file theme & `archondigital-core` mengecek keberadaan `class_exists( 'WooCommerce' )` secara aman sehingga website tidak mengalami fatal error apabila WooCommerce belum diaktifkan.
- Kompatibel dengan **High-Performance Order Storage (HPOS)** dan **WooCommerce Cart/Checkout Blocks** maupun **Shortcode Klasik** (`[woocommerce_cart]`, `[woocommerce_checkout]`, `[woocommerce_my_account]`).

---

## 4. Halaman, Fitur, & Hubungan Akun Pelanggan

### Halaman & Fitur Toko
1. **Katalog Produk (`/products/` & arsip WooCommerce):**
   - Menampilkan produk terpublikasi di WooCommerce lengkap dengan gambar, judul, kategori, label `Produk Digital` / `Pilihan Lisensi` / `Sale`, harga & harga diskon, tombol **Lihat Detail**, dan **Add to Cart**.
   - Filter kategori (`product_cat`), pencarian produk (`post_type=product`), pengurutan (`Relevansi` saat pencarian, `Default Katalog`, `Popularitas`, `Terbaru`, `Harga: Rendah ke Tinggi`, `Harga: Tinggi ke Rendah`), pagination, dan empty state.
2. **Detail Produk (`templates/single-product.html`):**
   - **Product Hero & Purchase Card:** Menggunakan WooCommerce Single Product Blocks native (`woocommerce/breadcrumbs`, `woocommerce/store-notices`, sticky `woocommerce/product-image-gallery`, kategori `core/post-terms`, judul `core/post-title` H1, ringkasan `core/post-excerpt`, serta Purchase Card yang memadukan `woocommerce/product-price`, status ketersediaan/unduhan `archondigital-theme/wc-single-purchase-status`, `woocommerce/add-to-cart-form` untuk Simple & Variable Product, dan `woocommerce/product-meta`).
   - **Informasi Produk & Spesifikasi Digital:** Menggunakan tab native `woocommerce/product-details` (`Deskripsi`, `Spesifikasi` untuk atribut, `Ulasan` bila aktif, serta `FAQ` hanya bila metadata `_ad_product_faq` terisi) berdampingan dengan kartu **Spesifikasi & Lisensi** (`archondigital-theme/wc-single-digital-specs`) berbasis data WooCommerce aktual, diikuti grid `archondigital-theme/wc-related-products` yang menyaring produk tidak dipublikasikan atau berslug `no-title`.
   - Pada **Appearance -> Editor -> Templates**, template **Single Product** (`single-product`) diregistrasikan untuk post type `product` dan tampil di bawah template milik theme aktif (**ArchonDigital Theme** / **All templates**) karena file `templates/single-product.html` berasal dari theme (WooCommerce menyembunyikan duplikat bawaan plugin apabila theme menyediakan template sendiri).
   - Publikasi produk tanpa judul (yang menghasilkan `/product/no-title/`) dicegah saat penyimpanan (`wp_insert_post_data`), dan produk tanpa judul / berslug `no-title` disembunyikan dari daftar katalog publik tanpa mengubah record database yang sudah ada.
   - Tautan unduhan file asli tidak pernah diekspos di halaman publik sebelum pembelian selesai.
3. **Cart, Checkout, & My Account:**
   - Keranjang, perhitungan subtotal/total, validasi checkout, halaman konfirmasi pesanan, riwayat pesanan, alamat, informasi akun, dan daftar unduhan file berizin WooCommerce.

### Hubungan Akun Toko (`customer`) & Client Portal (`archondigital_client`)
- Kedua sistem berbagi **satu akun pengguna WordPress (`wp_users`)**, tanpa membuat sistem registrasi tandingan.
- Pengguna yang mendaftar lewat **Client Portal (`/client-portal/`)** memiliki role `archondigital_client` (dengan verifikasi email SHA-256). Ketika pengguna tersebut berbelanja di WooCommerce atau membuka `/my-account/`, sesi WordPress yang sama tetap berlaku untuk memesan produk digital dan mengunduh file.
- `WooCommerceModule::preserve_portal_role_on_customer_update()` menjaga agar role `archondigital_client` tidak terhapus apabila WordPress/WooCommerce menetapkan role `customer`.
- Pengguna yang baru membuat akun saat **Checkout WooCommerce** memperoleh role `customer` untuk mengakses pesanan dan unduhan di `/my-account/`. Apabila membutuhkan akses Client Portal (proyek & brief terkelola), pengguna cukup mendaftar/verifikasi di `/client-portal/` atau administrator dapat menambahkan role `ArchonDigital Client` pada profil pengguna.
- Pesanan WooCommerce tidak pernah disalin ke tabel `ad_service_requests` atau `ad_projects`.

---

## 5. Konfigurasi WordPress & WooCommerce untuk Administrator

Setelah mengaktifkan plugin **WooCommerce**, **ArchonDigital Core**, **ArchonDigital Client Portal**, dan theme **ArchonDigital Theme**:

1. **Halaman Shop (`/products/`):**
   - Buka **WooCommerce -> Settings -> Products -> General**.
   - Atur **Shop page** ke halaman **Products** (`slug: products`) agar `/products/` menggunakan `archive-product.html` secara penuh. (Apabila belum diatur, template `page-products.html` tetap menampilkan query produk WooCommerce nyata secara dinamis.)
2. **Halaman Cart, Checkout, & My Account:**
   - Buka **WooCommerce -> Settings -> Advanced -> Page setup**.
   - Pastikan halaman **Cart**, **Checkout**, dan **My account** sudah dibuat, berstatus **Published**, dan terhubung.
   - Untuk halaman **My Account**, disarankan memilih template **ArchonDigital — Store (Cart / Checkout / Account)** (`page-store`) atau template default (CSS tema sudah menyesuaikan lebar workspace `1280px` otomatis).
3. **Pengaturan Produk Digital & Proteksi Unduhan:**
   - Buka **WooCommerce -> Settings -> Products -> Downloadable products**.
   - Pilih **File download method**: `Force Downloads` (atau `X-Accel-Redirect/X-Sendfile` bila dikonfigurasi di Nginx produksi) agar file di `wp-content/uploads/woocommerce_uploads/` terlindungi dan tidak dapat diunduh langsung tanpa otorisasi pesanan.
   - Saat membuat produk digital:
     - Centang **Virtual** dan **Downloadable**, unggah file di **Downloadable files**, atau gunakan **Variable product** + atribut `Lisensi` (misalnya `Single Site | Multi Site`) dengan file dan harga masing-masing variasi.
     - Isi field opsional **Informasi Produk Digital & Kompatibilitas (ArchonDigital)** di tab *General* bila ingin menampilkan versi, kompatibilitas sistem, format paket, dan catatan lisensi.
4. **Metode Pembayaran Pengujian Lokal (Tahap 5):**
   - Buka **WooCommerce -> Settings -> Payments**.
   - Untuk menguji checkout produk digital hingga status `Completed` dan membuka akses unduhan secara lokal di Laragon, aktifkan metode pembayaran bawaan WooCommerce yang mendukung pesanan **virtual / digital** serta **WooCommerce Checkout Blocks**, yaitu **Direct bank transfer (`bacs`)** atau **Check payments (`cheque`)** (beri label yang jelas pada *Title / Description* bahwa metode tersebut khusus **Pengujian Lokal (Tahap 5)**).
   - *Catatan:* Apabila hanya mengaktifkan **Cash on delivery (`cod`)**, WooCommerce secara default menyembunyikan COD untuk produk virtual/digital sehingga Checkout akan menghasilkan error `No payment method provided.` kecuali opsi **Enable for virtual orders** dicentang.
5. **Permalink:**
   - Buka **Settings -> Permalinks**, pastikan menggunakan **Post name** (`/%postname%/`) dan klik **Save Changes**.

---

## 6. Cara Pengujian Lokal di Laragon

1. Buka `http://archondigital.test/wp-admin/` dan cek **ArchonDigital -> Status Platform** untuk memastikan WooCommerce terbaca aktif dan halaman Shop/Cart/Checkout/My Account berstatus `publish`.
2. Periksa **WP Admin -> Products**: jika masih ada record lama tanpa judul (slug `no-title`), berikan judul & slug yang benar secara manual atau pindahkan ke Draft/Trash. Pastikan produk terpublikasi memiliki judul dan permalink valid.
3. Buat minimal 1 **Simple Downloadable Product** (dengan harga diskon opsional dan metadata kompatibilitas) dan 1 **Variable Downloadable Product** (dengan atribut `Lisensi`: `Single Site` & `Multi Site`, harga dan file berbeda per variasi).
4. Periksa **Appearance -> Editor -> Templates** dan pastikan template **Single Product** (`single-product`) tampil untuk post type `product` tanpa error validasi blok.
5. Uji alur publik di `http://archondigital.test/products/`:
   - Verifikasi pencarian, filter kategori, pengurutan (`Harga`, `Popularitas`, `Terbaru`, `Relevansi`), dan pagination.
   - Buka detail produk, pastikan breadcrumb, galeri, judul `H1`, harga, deskripsi, spesifikasi digital, Add to Cart, serta produk terkait tampil lengkap.
   - Buka detail produk variable, ubah pilihan lisensi, pastikan harga berubah sesuai variasi WooCommerce lalu klik **Add to Cart**.
6. Uji **Cart** dan **Checkout**:
   - Ubah kuantitas / hapus item di Cart, lanjutkan ke Checkout, selesaikan order menggunakan metode offline pengujian lokal.
7. Uji **Unduhan Digital & Proteksi**:
   - Ubah status order menjadi **Completed** di **WP Admin -> WooCommerce -> Orders**.
   - Buka **My Account -> Downloads**, verifikasi file dapat diunduh oleh pembeli pemilik order, dan ditolak ketika diakses sebagai guest atau akun pengguna lain.
8. Uji **Regresi Client Portal**:
   - Login sebagai akun `archondigital_client`, lakukan pembelian di WooCommerce, lalu buka `/client-portal/` dan pastikan akses Client Brief, Request, Proyek, Pesan, dan tombol **Keluar** tetap berfungsi normal.
9. Uji responsivitas pada lebar viewport `1440px`, `768px`, dan `390px` (pastikan tidak ada horizontal overflow dan seluruh tombol tetap >= 44px/48px).

---

## 7. Integrasi Pembayaran Lanjutan (Tahap 6)

- **Gateway Pembayaran Midtrans:** Integrasi resmi Midtrans Snap (`archondigital_midtrans`), dukungan Checkout Block & HPOS, serta endpoint webhook SHA-512 pada `plugins/archondigital-payments/` telah diimplementasikan pada **Tahap 6**. Lihat panduan konfigurasi, keamanan webhook, dan prosedur pengujian pada [`docs/midtrans-stage6.md`](midtrans-stage6.md).
- **Otomasi Invoice Layanan Client Portal:** Penagihan proyek layanan kustom di Client Portal tetap terpisah dari transaksi produk digital WooCommerce.
