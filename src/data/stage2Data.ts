export type PageId =
  | 'homepage'
  | 'services'
  | 'portfolio'
  | 'pricing'
  | 'articles'
  | 'products'
  | 'client-brief'
  | 'client-dashboard'
  | 'contact';

export const GENERATED_IMAGES = {
  heroWorkspace: '/src/assets/images/hero_archondigital_workspace_1795934150753.jpg',
  demoStorefront: '/src/assets/images/demo_web_storefront_1795934151852.jpg',
  demoServer: '/src/assets/images/demo_server_architecture_1795934152320.jpg',
  articleDesk: '/src/assets/images/article_engineering_desk_1795934152948.jpg',
};

export interface ServiceItem {
  number: string;
  id: string;
  title: string;
  summary: string;
  benefit: string;
  scope: string[];
  timelineEstimate: string;
  featured?: boolean;
}

export const SERVICES: ServiceItem[] = [
  {
    number: '01',
    id: 'umkm-landing',
    title: 'Website UMKM & Landing Page',
    summary: 'Halaman penawaran dan profil usaha yang cepat diakses, jelas menyampaikan produk, serta mudah dihubungkan ke WhatsApp atau formulir.',
    benefit: 'Membantu calon pembeli memahami penawaran usaha Anda dalam hitungan detik dari perangkat seluler.',
    scope: ['Struktur halaman responsif berbasis WordPress Block Theme', 'Optimasi kecepatan muat & dasar SEO on-page', 'Integrasi tombol WhatsApp dan formulir kontak'],
    timelineEstimate: 'Estimasi 7–14 hari kerja',
    featured: true,
  },
  {
    number: '02',
    id: 'company-profile',
    title: 'Company Profile',
    summary: 'Website resmi perusahaan dengan struktur informasi kredibel, tata letak editorial rapi, dan sistem pengelolaan konten yang mudah dirawat.',
    benefit: 'Menyajikan profil layanan, legalitas, dan alur kontak bisnis secara profesional bagi mitra maupun calon pelanggan.',
    scope: ['Arsitektur halaman Tentang, Layanan, Portfolio & Kontak', 'Sistem editor Gutenberg native tanpa ketergantungan builder berat', 'Konfigurasi metadata SEO dan sitemap dasar'],
    timelineEstimate: 'Estimasi 10–18 hari kerja',
  },
  {
    number: '03',
    id: 'ecommerce',
    title: 'Website E-Commerce',
    summary: 'Toko online berbasis WooCommerce dengan katalog terstruktur, pengelolaan stok, ongkos kirim, dan alur checkout yang ramah seluler.',
    benefit: 'Memindahkan proses pemesanan dari chat manual ke katalog mandiri yang tercatat rapi.',
    scope: ['Setup katalog produk, kategori, dan variasi sederhana', 'Konfigurasi alur checkout dan halaman akun pelanggan', 'Kesiapan integrasi gerbang pembayaran sesuai kebutuhan'],
    timelineEstimate: 'Estimasi 14–28 hari kerja',
  },
  {
    number: '04',
    id: 'custom-web',
    title: 'Sistem Web Custom',
    summary: 'Pengembangan sistem web, portal klien, atau modul plugin WordPress khusus yang mengikuti alur kerja internal bisnis Anda.',
    benefit: 'Menggantikan pencatatan tersebar dengan satu portal terpusat yang terstruktur dan aman.',
    scope: ['Perancangan skema data, hak akses pengguna, dan dashboard', 'Pengembangan modul terisolasi mengikuti standar keamanan kode', 'Dokumentasi penggunaan dan serah terima teknis'],
    timelineEstimate: 'Berdasarkan kompleksitas ruang lingkup',
    featured: true,
  },
  {
    number: '05',
    id: 'seo-optimization',
    title: 'SEO Optimization',
    summary: 'Pembenahan struktur teknis website, hierarki heading H1–H6, kecepatan halaman, dan schema data agar mudah dipahami mesin pencari.',
    benefit: 'Memastikan fondasi teknis website layak diindeks dengan benar tanpa trik manipulatif.',
    scope: ['Audit struktur heading, breadcrumb, dan internal linking', 'Optimasi Core Web Vitals, aset gambar, dan caching', 'Konfigurasi metadata artikel dan struktur migrasi URL'],
    timelineEstimate: 'Estimasi 5–10 hari kerja',
  },
  {
    number: '06',
    id: 'vps-server',
    title: 'VPS & Server Management',
    summary: 'Penyiapan, pengamanan, dan pemeliharaan VPS Linux untuk WordPress maupun aplikasi web agar stabil dan terpantau.',
    benefit: 'Mengurangi risiko downtime dan kesalahan konfigurasi server saat trafik atau kebutuhan sistem meningkat.',
    scope: ['Setup web server, PHP, database, dan SSL otomatis', 'Konfigurasi firewall dasar, hardening SSH, dan backup terjadwal', 'Pemantauan penggunaan resource dan pembaruan sistem'],
    timelineEstimate: 'Setup awal 2–5 hari kerja / berkala',
  },
  {
    number: '07',
    id: 'digital-automation',
    title: 'Digital Automation',
    summary: 'Penghubungan alur kerja antar formulir, notifikasi email/WhatsApp, webhook, dan sinkronisasi data operasional bisnis.',
    benefit: 'Memangkas input manual berulang sehingga tim fokus pada pekerjaan inti.',
    scope: ['Pemetaan alur pemicu (trigger) dan aksi otomatis', 'Integrasi webhook atau API antar layanan web', 'Pengujian skenario gagal dan dokumentasi alur'],
    timelineEstimate: 'Estimasi 5–14 hari kerja',
  },
];

export const WORKFLOW_STEPS = [
  {
    step: '01',
    title: 'Konsultasi & Client Brief',
    description: 'Memahami kebutuhan bisnis, target pengguna, dan batasan teknis melalui diskusi ringkas dan formulir brief terstruktur.',
  },
  {
    step: '02',
    title: 'Arsitektur & Rancangan UI',
    description: 'Menyusun sitemap, hierarki konten SEO, serta rancangan tampilan desktop dan mobile sebelum penulisan kode.',
  },
  {
    step: '03',
    title: 'Pengembangan Modular',
    description: 'Membangun theme native Gutenberg dan modul fungsional dengan standar keamanan input, validasi, dan performa.',
  },
  {
    step: '04',
    title: 'Pengujian & Serah Terima',
    description: 'Uji responsivitas, aksesibilitas, keamanan dasar, serta panduan pengelolaan agar tim Anda mandiri mengoperasikan situs.',
  },
];

export interface PortfolioItem {
  id: string;
  title: string;
  label: 'Demo' | 'Concept';
  category: 'Website UMKM' | 'E-Commerce' | 'Sistem Custom' | 'Infrastruktur';
  summary: string;
  architectureNote: string;
  stack: string[];
  image: string;
  highlights: string[];
}

export const PORTFOLIO_ITEMS: PortfolioItem[] = [
  {
    id: 'demo-umkm-katalog',
    title: 'Etalase Digital & Pemesanan UMKM Pangan',
    label: 'Demo',
    category: 'E-Commerce',
    summary: 'Demonstrasi toko online ringan berbasis WordPress Block Theme dengan alur katalog produk cepat untuk pelaku UMKM.',
    architectureNote: 'Dirancang untuk memisahkan lapisan tampilan FSE dan logika katalog WooCommerce agar mudah dikembangkan bertahap.',
    stack: ['WordPress FSE', 'WooCommerce Ready', 'PHP 8.1'],
    image: GENERATED_IMAGES.demoStorefront,
    highlights: [
      'Navigasi kategori produk satu klik untuk layar seluler',
      'Halaman detail produk dengan informasi varian dan pengiriman jelas',
      'Struktur heading H1–H3 bersih untuk pengindeksan katalog',
    ],
  },
  {
    id: 'demo-client-portal',
    title: 'Portal Klien & Pelacakan Proyek Terintegrasi',
    label: 'Concept',
    category: 'Sistem Custom',
    summary: 'Konsep arsitektur ruang kerja klien untuk memantau brief, status pengerjaan, invoice, dan komunikasi admin.',
    architectureNote: 'Memisahkan halaman publik marketing dengan workspace dashboard fungsional guna menjaga fokus operasional.',
    stack: ['Modular Plugin', 'REST Endpoint', 'MySQL'],
    image: GENERATED_IMAGES.heroWorkspace,
    highlights: [
      'Pemisahan peran akses klien dan admin berbasis capability checks',
      'Ringkasan tagihan dan status proyek dengan angka tabular',
      'Panel pesan terstruktur per proyek tanpa perlu berpindah aplikasi',
    ],
  },
  {
    id: 'concept-vps-stack',
    title: 'Arsitektur Deployment VPS & Otomasi Backup',
    label: 'Concept',
    category: 'Infrastruktur',
    summary: 'Rancangan stack server Linux terisolasi untuk WordPress berkinerja tinggi dengan pemisahan cache, database, dan backup.',
    architectureNote: 'Disiapkan sebagai standar manajemen VPS bagi bisnis yang bertumbuh melampaui batas shared hosting.',
    stack: ['Ubuntu LTS', 'Nginx + PHP-FPM', 'Automated Backup'],
    image: GENERATED_IMAGES.demoServer,
    highlights: [
      'Isolasi konfigurasi sensitif di luar repository kode',
      'Jadwal pencadangan database dan media ke penyimpanan terpisah',
      'Pemantauan status layanan dan sertifikat SSL otomatis',
    ],
  },
];

export interface PricingPackage {
  id: string;
  name: string;
  audience: string;
  pricePlaceholder: string;
  scope: string[];
  recommended?: boolean;
}

export const PRICING_PACKAGES: PricingPackage[] = [
  {
    id: 'paket-landing',
    name: 'Landing Page UMKM',
    audience: 'Usaha rintisan & penawaran fokus tunggal',
    pricePlaceholder: 'Estimasi mulai Rp [Nilai Belum Final]',
    scope: [
      '1 halaman terstruktur (Hero, Layanan, FAQ, CTA)',
      'Desain responsif Desktop, Tablet & Mobile',
      'Integrasi WhatsApp & formulir konsultasi',
      'Optimasi dasar kecepatan & struktur SEO',
    ],
  },
  {
    id: 'paket-company',
    name: 'Company Profile Bisnis',
    audience: 'Perusahaan & UMKM yang butuh kredibilitas resmi',
    pricePlaceholder: 'Estimasi mulai Rp [Nilai Belum Final]',
    recommended: true,
    scope: [
      '5–7 halaman utama (Beranda, Layanan, Portfolio, Artikel, Kontak)',
      'WordPress Native Block Theme (mudah disunting via Gutenberg)',
      'Setup dasar SEO on-page & sitemap XML',
      'Panduan penggunaan editor untuk tim internal',
    ],
  },
  {
    id: 'paket-custom',
    name: 'E-Commerce / Sistem Custom',
    audience: 'Toko online terstruktur atau alur kerja portal khusus',
    pricePlaceholder: 'Penawaran sesuai ruang lingkup',
    scope: [
      'Katalog produk WooCommerce atau modul plugin custom',
      'Arsitektur database dan hak akses pengguna',
      'Kesiapan integrasi pembayaran & otomasi webhook',
      'Opsi penyiapan VPS & pemeliharaan berkala',
    ],
  },
];

export const PRICING_COMPARISON = [
  { feature: 'Basis Teknologi', landing: 'WordPress Block Theme', company: 'WordPress Block Theme', custom: 'WP Block Theme + Plugin Modular' },
  { feature: 'Jumlah Halaman Awal', landing: '1 Halaman Utama', company: '5–7 Halaman Terstruktur', custom: 'Sesuai Spesifikasi Sistem' },
  { feature: 'Panel Editor Konten', landing: 'Gutenberg Native', company: 'Gutenberg Native', custom: 'Gutenberg + Admin Modul' },
  { feature: 'Struktur SEO Teknis', landing: 'Dasar (H1–H6, Meta)', company: 'Menyeluruh + Arsip Artikel', custom: 'Menyeluruh + Schema Katalog' },
  { feature: 'Domain & VPS/Hosting', landing: 'Biaya terpisah (opsional)', company: 'Biaya terpisah (opsional)', custom: 'Rekomendasi VPS Terkelola' },
];

export interface ArticleItem {
  slug: string;
  title: string;
  category: 'WordPress' | 'Server & VPS' | 'SEO Teknis' | 'Otomasi';
  date: string;
  readTime: string;
  author: string;
  excerpt: string;
  featured?: boolean;
  image: string;
  toc: { id: string; label: string }[];
  sections: { id: string; heading: string; body: string }[];
}

export const ARTICLES: ArticleItem[] = [
  {
    slug: 'mengapa-wordpress-native-block-theme-lebih-tahan-lama',
    title: 'Mengapa WordPress Native Block Theme Lebih Mudah Dirawat untuk Bisnis',
    category: 'WordPress',
    date: '20 Nov 2026',
    readTime: '5 mnt baca',
    author: 'Tim Teknis ArchonDigital',
    featured: true,
    image: GENERATED_IMAGES.articleDesk,
    excerpt: 'Membandingkan arsitektur Full Site Editing bawaan WordPress dengan ketergantungan page builder pihak ketiga dari sisi performa dan biaya pemeliharaan.',
    toc: [
      { id: 'masalah-builder', label: 'Beban Kode pada Page Builder Eksternal' },
      { id: 'keunggulan-fse', label: 'Struktur Token di theme.json' },
      { id: 'kesiapan-jangka-panjang', label: 'Kesiapan Migrasi & Pembaruan' },
    ],
    sections: [
      {
        id: 'masalah-builder',
        heading: 'Beban Kode pada Page Builder Eksternal',
        body: 'Banyak situs bisnis mengalami perlambatan dan ketergantungan lisensi akibat lapisan DOM berlapis yang dihasilkan page builder tambahan. Ketika pembaruan WordPress atau PHP dirilis, risiko konflik plugin meningkat.',
      },
      {
        id: 'keunggulan-fse',
        heading: 'Struktur Token di theme.json',
        body: 'Dengan Native Block Theme, warna merek, skala tipografi, jarak antarblok, dan tata letak diatur terpusat melalui theme.json sehingga tim internal dapat menyunting konten tanpa merusak konsistensi desain.',
      },
      {
        id: 'kesiapan-jangka-panjang',
        heading: 'Kesiapan Migrasi & Pembaruan',
        body: 'Struktur artikel standar Gutenberg juga memastikan proses migrasi konten—seperti pemindahan arsip dari blog.archondigital.web.id—berjalan bersih tanpa kode pendek usang.',
      },
    ],
  },
  {
    slug: 'checklist-dasar-keamanan-vps-untuk-website-umkm',
    title: 'Checklist Dasar Pengamanan VPS Linux Sebelum Website Bisnis Diluncurkan',
    category: 'Server & VPS',
    date: '14 Nov 2026',
    readTime: '6 mnt baca',
    author: 'Tim Teknis ArchonDigital',
    image: GENERATED_IMAGES.demoServer,
    excerpt: 'Langkah fundamental mulai dari otentikasi SSH berbasis kunci, pembatasan port firewall, hingga jadwal pencadangan otomatis.',
    toc: [
      { id: 'ssh-hardening', label: 'Pengamanan Akses SSH' },
      { id: 'firewall-ssl', label: 'Firewall & Sertifikat SSL' },
      { id: 'backup-terjadwal', label: 'Pencadangan Terjadwal' },
    ],
    sections: [
      {
        id: 'ssh-hardening',
        heading: 'Pengamanan Akses SSH',
        body: 'Nonaktifkan login root berbasis kata sandi sejak hari pertama dan gunakan SSH key pair agar akses server tetap terkendali.',
      },
      {
        id: 'firewall-ssl',
        heading: 'Firewall & Sertifikat SSL',
        body: 'Hanya buka port yang benar-benar diperlukan (HTTP/HTTPS dan port SSH terkonfigurasi) serta aktifkan pembaruan SSL otomatis.',
      },
      {
        id: 'backup-terjadwal',
        heading: 'Pencadangan Terjadwal',
        body: 'Simpan salinan database dan berkas unggahan di lokasi terpisah dari server utama agar pemulihan dapat dilakukan cepat bila terjadi gangguan.',
      },
    ],
  },
  {
    slug: 'struktur-heading-dan-breadcrumb-untuk-seo-teknis',
    title: 'Menata Hierarki Heading H1–H6 dan Breadcrumb agar Ramah Mesin Pencari',
    category: 'SEO Teknis',
    date: '08 Nov 2026',
    readTime: '4 mnt baca',
    author: 'Tim Teknis ArchonDigital',
    image: GENERATED_IMAGES.demoStorefront,
    excerpt: 'Kesalahan umum struktur heading yang sering terjadi pada desain web dan cara merapikannya agar pembaca serta crawler memahami konteks halaman.',
    toc: [
      { id: 'satu-h1', label: 'Aturan Satu H1 per Halaman' },
      { id: 'breadcrumb-konteks', label: 'Peran Breadcrumb & Tautan Internal' },
    ],
    sections: [
      {
        id: 'satu-h1',
        heading: 'Aturan Satu H1 per Halaman',
        body: 'Pastikan setiap halaman memiliki satu H1 yang merangkum topik utama halaman, diikuti H2 dan H3 secara berurutan tanpa melompati tingkatan.',
      },
      {
        id: 'breadcrumb-konteks',
        heading: 'Peran Breadcrumb & Tautan Internal',
        body: 'Breadcrumb mempermudah pengguna kembali ke kategori induk sekaligus memberi sinyal hierarki halaman yang jelas bagi mesin pencari.',
      },
    ],
  },
];

export interface ProductItem {
  slug: string;
  title: string;
  category: 'Template WordPress' | 'Plugin Utilitas' | 'Otomasi' | 'Panduan Teknis';
  licenseSingle: string;
  licenseMulti: string;
  priceNote: string;
  summary: string;
  compatibility: string;
  image: string;
  specs: string[];
}

export const PRODUCTS: ProductItem[] = [
  {
    slug: 'archon-fse-business-starter',
    title: 'Archon FSE Business Starter Theme',
    category: 'Template WordPress',
    licenseSingle: 'Rp [Harga Acuan Single]',
    licenseMulti: 'Rp [Harga Acuan Multi]',
    priceNote: 'Harga acuan katalog (menunggu aktivasi WooCommerce)',
    summary: 'Paket block patterns dan tema WordPress ringan yang dirancang khusus untuk profil usaha UMKM dengan struktur Gutenberg native.',
    compatibility: 'WordPress 6.5+ · PHP 8.1+ · Gutenberg Native',
    image: GENERATED_IMAGES.demoStorefront,
    specs: [
      '12 pola blok siap pakai (Hero, Layanan, FAQ, Kontak)',
      'Konfigurasi warna & tipografi terpusat di theme.json',
      'Bebas dependensi page builder tambahan',
    ],
  },
  {
    slug: 'wp-vps-hardening-blueprint',
    title: 'Panduan & Skrip Setup VPS WordPress',
    category: 'Panduan Teknis',
    licenseSingle: 'Rp [Harga Acuan Personal]',
    licenseMulti: 'Rp [Harga Acuan Tim]',
    priceNote: 'Harga acuan katalog (menunggu aktivasi WooCommerce)',
    summary: 'Dokumentasi terstruktur dan skrip konfigurasi awal Nginx, PHP-FPM, firewall, dan backup otomatis untuk deployment WordPress.',
    compatibility: 'Ubuntu 22.04 / 24.04 LTS · Nginx · MySQL 8',
    image: GENERATED_IMAGES.demoServer,
    specs: [
      'Template konfigurasi server siap audit',
      'Skrip rotasi backup database terenkripsi',
      'Checklist verifikasi pasca-instalasi',
    ],
  },
  {
    slug: 'lead-webhook-bridge',
    title: 'Formulir ke Notifikasi Webhook Kit',
    category: 'Otomasi',
    licenseSingle: 'Rp [Harga Acuan Single]',
    licenseMulti: 'Rp [Harga Acuan Multi]',
    priceNote: 'Harga acuan katalog (menunggu aktivasi WooCommerce)',
    summary: 'Pola integrasi ringan untuk meneruskan data formulir website ke endpoint notifikasi tim maupun pencatatan spreadsheet.',
    compatibility: 'WordPress 6.5+ · REST API · PHP 8.1+',
    image: GENERATED_IMAGES.heroWorkspace,
    specs: [
      'Validasi tanda tangan payload webhook',
      'Antrean ulang otomatis saat endpoint tujuan sibuk',
      'Log pengiriman ringkas di panel admin',
    ],
  },
];

export const GENERAL_FAQS = [
  {
    q: 'Apakah ArchonDigital menerima jasa pengembangan selain WordPress?',
    a: 'Fokus utama kami pada website bisnis berbasis WordPress Block Theme, WooCommerce, sistem web custom PHP/JavaScript, pengelolaan VPS, SEO teknis, dan otomasi alur kerja.',
  },
  {
    q: 'Apakah saya harus menyiapkan desain sendiri sebelum mengisi Client Brief?',
    a: 'Tidak wajib. Anda cukup menjelaskan tujuan bisnis, daftar layanan atau produk, serta referensi tampilan yang disukai melalui formulir Client Brief.',
  },
  {
    q: 'Apakah harga paket sudah termasuk biaya domain dan VPS?',
    a: 'Biaya domain dan server/VPS dipisahkan secara transparan agar akun infrastruktur tetap menjadi milik penuh Anda. Kami dapat membantu proses penyiapannya.',
  },
  {
    q: 'Apakah proyek yang ditampilkan di Portfolio merupakan proyek klien?',
    a: 'Saat ini seluruh item pada halaman Portfolio adalah proyek internal dan demonstrasi yang diberi label eksplisit Demo atau Concept.',
  },
];
