import { ArrowRight } from 'lucide-react';
import type { PageId } from '../data/stage2Data';
import type { ViewportMode } from './SiteChrome';

interface WireframeFlowsViewProps {
  activePage: PageId;
  onSelectPage: (page: PageId) => void;
  viewport: ViewportMode;
}

const SITEMAP_ROUTES: { id: PageId; path: string; title: string; role: string }[] = [
  { id: 'homepage', path: '/', title: 'Homepage', role: 'Hero, 7 layanan, alur kerja, demo, produk, artikel, FAQ, CTA' },
  { id: 'services', path: '/services/', title: 'Services', role: 'Detail 7 kategori layanan teknis, ruang lingkup, proses, FAQ' },
  { id: 'portfolio', path: '/portfolio/', title: 'Portfolio', role: 'Grid showcase berlabel Demo/Concept, filter kategori, tech stack' },
  { id: 'pricing', path: '/pricing/', title: 'Pricing', role: 'Paket placeholder belum final, tabel perbandingan, biaya tambahan' },
  { id: 'articles', path: '/articles/', title: 'Articles', role: 'Search, kategori, featured, detail artikel + TOC (siap migrasi blog)' },
  { id: 'products', path: '/products/', title: 'Products', role: 'Katalog produk digital, filter, lisensi (pola siap WooCommerce)' },
  { id: 'client-brief', path: '/client-brief/', title: 'Client Brief', role: 'Formulir 3 langkah ringkas: kontak, kebutuhan, referensi & kirim' },
  { id: 'client-dashboard', path: '/client-portal/', title: 'Client Dashboard', role: 'Workspace operasional: ringkasan, pesanan, proyek, invoice, pesan, profil' },
  { id: 'contact', path: '/contact/', title: 'Contact', role: 'Info kontak, formulir konsultasi, CTA WhatsApp, FAQ' },
];

const WIREFRAME_BLOCKS: Record<PageId, { h1: string; blocks: string[] }> = {
  homepage: {
    h1: 'Website & Sistem Web Terstruktur untuk Bisnis dan UMKM',
    blocks: [
      '1. Header 3-Zona (Wordmark | 5 Nav | Portal + Mulai Brief)',
      '2. Dark Hero (#0B1726): Split Value Proposition + CTA + Visual 16:9',
      '3. Bento/List 7 Layanan (#FFFFFF) + Link ke /services/',
      '4. Alur Kerja 4 Langkah (#F3F6FA)',
      '5. Showcase Portfolio Demo & Concept (#FFFFFF)',
      '6. Pendekatan Teknis ArchonDigital (#10243B)',
      '7. Preview Produk Digital (#F3F6FA)',
      '8. Artikel Terbaru & FAQ Accordion (#FFFFFF)',
      '9. Closing CTA & 4-Column Footer (#0B1726)',
    ],
  },
  services: {
    h1: 'Layanan Pengembangan Website & Solusi Teknologi',
    blocks: [
      '1. Breadcrumb (Beranda / Services) + Page Header (#F3F6FA)',
      '2. Quick-Jump Anchor 7 Kategori Layanan',
      '3. 7 Blok Detail Layanan (Manfaat, Ruang Lingkup, Estimasi)',
      '4. Alur Pengerjaan Proyek (4 Langkah)',
      '5. FAQ Layanan + CTA Konsultasi',
    ],
  },
  portfolio: {
    h1: 'Showcase Demo & Proyek Internal',
    blocks: [
      '1. Breadcrumb + Page Header + Penjelasan Label Demo/Concept',
      '2. Segmented Filter Kategori (Semua, UMKM, E-Commerce, Sistem Custom, Infrastruktur)',
      '3. Grid Project Card (Thumbnail 4:3, Label Demo/Concept, Ringkasan, Tech Stack)',
      '4. Drawer/Detail Modal (Masalah, Arsitektur, CTA Buat Proyek Serupa)',
    ],
  },
  pricing: {
    h1: 'Paket Layanan & Estimasi Biaya',
    blocks: [
      '1. Breadcrumb + Page Header + Banner Estimasi Belum Final',
      '2. 3 Paket Card (Landing Page UMKM, Company Profile, E-Commerce/Custom)',
      '3. Tabel Perbandingan Paket (tabular-nums)',
      '4. Informasi Biaya Tambahan (Domain, VPS, Integrasi) + FAQ Harga',
    ],
  },
  articles: {
    h1: 'Artikel & Catatan Teknis (Siap Migrasi blog.archondigital.web.id)',
    blocks: [
      '1. Breadcrumb + Page Header + Search & Filter Kategori',
      '2. Featured Article (Split 2 Kolom)',
      '3. Grid Article Card + Pagination Numerik',
      '4. Detail Artikel: H1, Meta Polos, Gambar 16:9, Prose 740px + Sticky TOC + Related Articles',
    ],
  },
  products: {
    h1: 'Katalog Produk Digital (Siap WooCommerce)',
    blocks: [
      '1. Breadcrumb + Page Header + Search & Filter Kategori Produk',
      '2. Grid Product Card (Thumbnail 4:3, Tipe Lisensi, Harga Acuan)',
      '3. Detail Produk: Galeri Kiri + Pemilih Lisensi & CTA Beli Kanan + Tab Spesifikasi',
    ],
  },
  'client-brief': {
    h1: 'Formulir Client Brief Terpandu',
    blocks: [
      '1. Breadcrumb + Intro Tujuan Brief (Estimasi 3–5 menit)',
      '2. Step 1: Data Kontak & Pilih Jenis Layanan',
      '3. Step 2: Kebutuhan Proyek, Anggaran & Target Waktu',
      '4. Step 3: Tautan Referensi & Persetujuan Pengiriman',
    ],
  },
  'client-dashboard': {
    h1: 'Client Portal Workspace (Operasional)',
    blocks: [
      '1. Workspace Top Bar + Sidebar 256px (Desktop) / Drawer (Mobile)',
      '2. 4 Kartu Ringkasan Akun (tabular-nums)',
      '3. Tabel Pesanan & Timeline Milestone Proyek',
      '4. Tabel Invoice & Panel Pesan Admin + Notifikasi + Pengaturan Profil',
    ],
  },
  contact: {
    h1: 'Konsultasi & Kontak ArchonDigital',
    blocks: [
      '1. Breadcrumb + Page Header',
      '2. Split 2 Kolom: Info Kontak & CTA WhatsApp | Formulir Konsultasi',
      '3. Jam Operasional Placeholder + FAQ Kontak',
    ],
  },
};

export function WireframeFlowsView({ activePage, onSelectPage, viewport }: WireframeFlowsViewProps) {
  const wf = WIREFRAME_BLOCKS[activePage];

  return (
    <div className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-12">
      <div className="border-b border-[#D8E2EE] pb-8">
        <div className="text-xs font-semibold text-[#0A7E8C] mb-2">Arsitektur Informasi · Tahap 2</div>
        <h1 className="text-3xl font-extrabold text-[#10243B] tracking-tight mb-2">
          Sitemap, User Flow & Wireframe Halaman
        </h1>
        <p className="text-sm text-[#475569]">
          Pilih rute pada Sitemap di bawah untuk memeriksa susunan blok wireframe dan struktur heading SEO halaman tersebut.
        </p>
      </div>

      {/* Sitemap */}
      <section className="space-y-4">
        <h2 className="text-xl font-bold text-[#10243B]">01. Sitemap & Navigasi (9 Halaman Utama)</h2>
        <div className={`grid ${viewport === 'mobile' ? 'grid-cols-1' : 'sm:grid-cols-2 lg:grid-cols-3'} gap-4`}>
          {SITEMAP_ROUTES.map((route) => {
            const selected = activePage === route.id;
            return (
              <button
                key={route.id}
                type="button"
                onClick={() => onSelectPage(route.id)}
                className={`text-left p-4 rounded-lg border transition-colors cursor-pointer ${
                  selected ? 'border-[#10243B] bg-[#F3F6FA]' : 'border-[#D8E2EE] bg-white hover:border-[#B9C7D9]'
                }`}
              >
                <div className="font-mono text-xs text-[#0A7E8C]">{route.path}</div>
                <div className="text-base font-bold text-[#10243B] mt-1">{route.title}</div>
                <p className="text-xs text-[#475569] mt-1 leading-relaxed">{route.role}</p>
              </button>
            );
          })}
        </div>
      </section>

      {/* Wireframe Inspector */}
      <section className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-xl font-bold text-[#10243B]">
            02. Struktur Wireframe: {SITEMAP_ROUTES.find((r) => r.id === activePage)?.title} ({viewport.toUpperCase()})
          </h2>
          <span className="font-mono text-xs text-[#64748B]">
            Layout: {viewport === 'desktop' ? '12 Kolom (1440px)' : viewport === 'tablet' ? '8 Kolom (768px)' : '4 Kolom Stack (390px)'}
          </span>
        </div>

        <div className="border border-dashed border-[#B9C7D9] rounded-lg p-6 bg-[#F3F6FA] space-y-3">
          <div className="p-3 bg-white border border-[#D8E2EE] rounded text-xs font-mono text-[#10243B]">
            <strong>H1 SEO:</strong> {wf.h1}
          </div>
          {wf.blocks.map((block) => (
            <div key={block} className="p-4 bg-white border border-[#D8E2EE] rounded-md text-sm font-medium text-[#10243B]">
              {block}
            </div>
          ))}
        </div>
      </section>

      {/* User Flows */}
      <section className="space-y-4">
        <h2 className="text-xl font-bold text-[#10243B]">03. Empat User Flow Utama</h2>
        <div className={`grid ${viewport === 'mobile' ? 'grid-cols-1' : 'md:grid-cols-2'} gap-4`}>
          {[
            {
              title: 'Flow 1: Eksplorasi Layanan ke Konsultasi',
              steps: ['Homepage Hero', 'Services / Pricing', 'Contact / WhatsApp'],
            },
            {
              title: 'Flow 2: Evaluasi Demo ke Client Brief',
              steps: ['Portfolio (Demo/Concept)', 'Detail Proyek', 'Client Brief 3-Langkah'],
            },
            {
              title: 'Flow 3: Artikel Teknis ke Produk Digital',
              steps: ['Articles + TOC', 'CTA Produk Terkait', 'Products Detail & Lisensi'],
            },
            {
              title: 'Flow 4: Pengelolaan di Client Dashboard',
              steps: ['Akses Portal', 'Ringkasan & Proyek', 'Invoice & Pesan Admin'],
            },
          ].map((flow) => (
            <div key={flow.title} className="p-5 border border-[#D8E2EE] rounded-lg bg-white space-y-3">
              <div className="text-sm font-bold text-[#10243B]">{flow.title}</div>
              <div className="flex flex-wrap items-center gap-2 text-xs text-[#475569]">
                {flow.steps.map((s, idx) => (
                  <span key={s} className="inline-flex items-center gap-2">
                    <span className="px-2.5 py-1 bg-[#F3F6FA] border border-[#D8E2EE] rounded text-[#10243B] font-medium">{s}</span>
                    {idx < flow.steps.length - 1 && <ArrowRight className="w-3.5 h-3.5 text-[#0A7E8C]" />}
                  </span>
                ))}
              </div>
            </div>
          ))}
        </div>
      </section>
    </div>
  );
}
