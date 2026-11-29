import { useState } from 'react';
import {
  ArrowRight,
  ChevronDown,
  ChevronUp,
  Search,
  Check,
  Info,
  MessageCircle,
  X,
  ArrowLeft,
} from 'lucide-react';
import {
  ARTICLES,
  GENERAL_FAQS,
  GENERATED_IMAGES,
  PORTFOLIO_ITEMS,
  PRICING_COMPARISON,
  PRICING_PACKAGES,
  PRODUCTS,
  SERVICES,
  WORKFLOW_STEPS,
  type ArticleItem,
  type PageId,
  type PortfolioItem,
  type ProductItem,
} from '../data/stage2Data';
import type { ViewportMode } from './SiteChrome';

interface PublicPagesProps {
  page: Exclude<PageId, 'client-dashboard'>;
  viewport: ViewportMode;
  onNavigate: (page: PageId) => void;
}

function Breadcrumb({ items, onHome, isMobile }: { items: string[]; onHome: () => void; isMobile?: boolean }) {
  return (
    <nav aria-label="Breadcrumb" className="text-xs text-[#64748B] mb-3 flex flex-wrap items-center gap-1.5">
      <button
        type="button"
        onClick={onHome}
        className={`inline-flex items-center -my-2 ${isMobile ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#10243B] cursor-pointer`}
      >
        Beranda
      </button>
      {items.map((label, idx) => (
        <span key={label} className="inline-flex items-center gap-1.5">
          <span aria-hidden="true">/</span>
          <span className={idx === items.length - 1 ? 'text-[#10243B] font-semibold' : ''}>{label}</span>
        </span>
      ))}
    </nav>
  );
}

function PageHeader({
  breadcrumb,
  title,
  subtitle,
  onHome,
  isMobile,
}: {
  breadcrumb: string[];
  title: string;
  subtitle: string;
  onHome: () => void;
  isMobile?: boolean;
}) {
  return (
    <section className="bg-[#F3F6FA] border-b border-[#D8E2EE] py-12 px-4 lg:px-8">
      <div className="max-w-[1160px] mx-auto">
        <Breadcrumb items={breadcrumb} onHome={onHome} isMobile={isMobile} />
        <h1 className="text-3xl lg:text-[42px] font-extrabold text-[#10243B] tracking-tight leading-tight max-w-3xl">
          {title}
        </h1>
        <p className="text-base text-[#475569] mt-3 max-w-2xl leading-relaxed">{subtitle}</p>
      </div>
    </section>
  );
}

function FaqAccordion({ items }: { items: { q: string; a: string }[] }) {
  const [openIdx, setOpenIdx] = useState<number | null>(0);

  return (
    <div className="divide-y divide-[#D8E2EE] border-t border-b border-[#D8E2EE]">
      {items.map((item, idx) => {
        const isOpen = openIdx === idx;
        return (
          <div key={item.q}>
            <button
              type="button"
              onClick={() => setOpenIdx(isOpen ? null : idx)}
              aria-expanded={isOpen}
              className="w-full py-4 min-h-[52px] flex items-center justify-between gap-4 text-left cursor-pointer group"
            >
              <span className="text-base font-semibold text-[#10243B] group-hover:text-[#0A7E8C] transition-colors">
                {item.q}
              </span>
              {isOpen ? (
                <ChevronUp className="w-4 h-4 text-[#10243B] shrink-0" />
              ) : (
                <ChevronDown className="w-4 h-4 text-[#64748B] shrink-0" />
              )}
            </button>
            {isOpen && <p className="pb-4 text-sm text-[#475569] leading-relaxed max-w-3xl">{item.a}</p>}
          </div>
        );
      })}
    </div>
  );
}

export function PublicPages({ page, viewport, onNavigate }: PublicPagesProps) {
  const isMobile = viewport === 'mobile';
  const isTablet = viewport === 'tablet';
  const isDesktop = viewport === 'desktop';

  // Portfolio state
  const [portfolioFilter, setPortfolioFilter] = useState<string>('Semua');
  const [selectedProject, setSelectedProject] = useState<PortfolioItem | null>(null);

  // Articles state
  const [articleSearch, setArticleSearch] = useState('');
  const [articleCategory, setArticleCategory] = useState('Semua');
  const [selectedArticle, setSelectedArticle] = useState<ArticleItem | null>(null);

  // Products state
  const [productSearch, setProductSearch] = useState('');
  const [productCategory, setProductCategory] = useState('Semua');
  const [selectedProduct, setSelectedProduct] = useState<ProductItem | null>(null);
  const [selectedLicense, setSelectedLicense] = useState<'single' | 'multi'>('single');
  const [productTab, setProductTab] = useState<'desc' | 'license' | 'reqs'>('desc');
  const [cartFeedback, setCartFeedback] = useState(false);

  // Client Brief state
  const [briefStep, setBriefStep] = useState<1 | 2 | 3>(1);
  const [briefForm, setBriefForm] = useState({
    name: '',
    email: '',
    whatsapp: '',
    service: SERVICES[0].title,
    goal: '',
    budget: 'Belum ditentukan (butuh estimasi)',
    timeline: 'Fleksibel (3–5 minggu)',
    reference: '',
    consent: false,
  });
  const [briefError, setBriefError] = useState('');
  const [briefSubmitted, setBriefSubmitted] = useState(false);

  // Contact state
  const [contactForm, setContactForm] = useState({ name: '', contact: '', topic: 'Website UMKM & Landing Page', message: '' });
  const [contactSent, setContactSent] = useState(false);

  const grid3 = isMobile ? 'grid-cols-1' : isTablet ? 'grid-cols-2' : 'grid-cols-3';
  const grid2 = isMobile ? 'grid-cols-1' : 'grid-cols-2';
  const btnTouch = isMobile ? 'min-h-[48px]' : 'min-h-[44px]';
  const inputTouch = isMobile ? 'h-12' : 'h-11';
  const inlineTouch = isMobile ? 'inline-flex items-center min-h-[48px] min-w-[48px] -my-2' : 'inline-flex items-center min-h-[44px] min-w-[44px] -my-2';

  // ---------------- 1. HOMEPAGE ----------------
  if (page === 'homepage') {
    return (
      <div>
        {/* Dark Cinematic Hero */}
        <section className="bg-[#0B1726] text-white py-14 lg:py-24 px-4 lg:px-8">
          <div className={`max-w-[1160px] mx-auto grid ${isDesktop ? 'grid-cols-12 items-center gap-12' : 'grid-cols-1 gap-8'}`}>
            <div className={isDesktop ? 'col-span-7 space-y-6' : 'space-y-5'}>
              <p className="text-xs font-semibold uppercase tracking-widest text-[#29D5E8]">
                ArchonDigital · Web & Technology Solutions
              </p>
              <h1 className={`${isMobile ? 'text-[34px]' : 'text-4xl lg:text-[52px]'} font-extrabold tracking-tight leading-[1.12] text-white`}>
                Website dan Sistem Web Terstruktur untuk Bisnis dan UMKM
              </h1>
              <p className="text-base lg:text-lg text-[#CBD5E1] leading-relaxed max-w-xl">
                Kami merancang dan membangun website UMKM, company profile, e-commerce, sistem web custom, optimasi SEO teknis, pengelolaan VPS, hingga otomasi digital yang mudah dirawat.
              </p>
              <div className={`flex ${isMobile ? 'flex-col' : 'flex-row items-center'} gap-3 pt-2`}>
                <button
                  type="button"
                  onClick={() => onNavigate('client-brief')}
                  className={`${isMobile ? 'w-full' : ''} px-6 min-h-[48px] bg-[#29D5E8] text-[#0B1726] text-sm font-bold rounded-md hover:bg-[#1EC2D6] transition-colors inline-flex items-center justify-center gap-2 cursor-pointer`}
                >
                  <span>Mulai Konsultasi & Brief</span>
                  <ArrowRight className="w-4 h-4" />
                </button>
                <button
                  type="button"
                  onClick={() => onNavigate('services')}
                  className={`${isMobile ? 'w-full' : ''} px-6 min-h-[48px] border border-[#334E6E] text-white text-sm font-semibold rounded-md hover:bg-[#132942] transition-colors cursor-pointer`}
                >
                  Pelajari 7 Layanan
                </button>
              </div>
            </div>

            <div className={isDesktop ? 'col-span-5' : ''}>
              <div className="rounded-xl overflow-hidden border border-[#1E3552] bg-[#132942] aspect-[16/9]">
                <img
                  src={GENERATED_IMAGES.heroWorkspace}
                  alt="Lingkungan kerja rekayasa web dan arsitektur sistem ArchonDigital"
                  referrerPolicy="no-referrer"
                  className="w-full h-full object-cover"
                />
              </div>
            </div>
          </div>
        </section>

        {/* Services Overview (Asymmetric Bento + List) */}
        <section className="bg-white py-16 lg:py-24 px-4 lg:px-8">
          <div className="max-w-[1160px] mx-auto space-y-10">
            <div className={`flex ${isMobile ? 'flex-col items-start' : 'flex-col md:flex-row md:items-end'} justify-between gap-4`}>
              <div className="max-w-xl">
                <h2 className="text-2xl lg:text-3xl font-bold text-[#10243B]">Layanan Pengembangan & Infrastruktur</h2>
                <p className="text-sm lg:text-base text-[#475569] mt-2 leading-relaxed">
                  Fokus pada fondasi teknologi yang bersih, cepat, dan relevan bagi operasional bisnis tanpa klaim pemasaran berlebihan.
                </p>
              </div>
              <button
                type="button"
                onClick={() => onNavigate('services')}
                className={`text-sm font-semibold text-[#0A7E8C] hover:underline ${inlineTouch} gap-1.5 shrink-0 cursor-pointer`}
              >
                <span>Detail seluruh layanan</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>

            {/* Row 1: 2 Featured Services */}
            <div className={`grid ${grid2} gap-6`}>
              {SERVICES.slice(0, 2).map((srv) => (
                <div key={srv.id} className="p-6 rounded-lg border border-[#D8E2EE] bg-white hover:border-[#10243B] transition-colors flex flex-col justify-between">
                  <div>
                    <div className="text-xs font-mono font-semibold text-[#0A7E8C] mb-2">{srv.number}</div>
                    <h3 className="text-xl font-bold text-[#10243B] mb-2">{srv.title}</h3>
                    <p className="text-sm text-[#475569] leading-relaxed">{srv.summary}</p>
                  </div>
                  <div className="mt-5 pt-4 border-t border-[#D8E2EE] text-xs text-[#64748B] flex items-center justify-between">
                    <span>{srv.timelineEstimate}</span>
                    <button type="button" onClick={() => onNavigate('services')} className={`${inlineTouch} font-semibold text-[#10243B] hover:text-[#0A7E8C] cursor-pointer`}>
                      Ruang lingkup
                    </button>
                  </div>
                </div>
              ))}
            </div>

            {/* Row 2: Remaining 5 Services */}
            <div className={`grid ${grid3} gap-5`}>
              {SERVICES.slice(2).map((srv) => (
                <div key={srv.id} className="p-5 rounded-lg border border-[#D8E2EE] bg-[#F3F6FA]/50 hover:bg-white hover:border-[#10243B] transition-colors">
                  <div className="text-xs font-mono font-semibold text-[#0A7E8C] mb-1.5">{srv.number}</div>
                  <h3 className="text-base font-bold text-[#10243B] mb-1.5">{srv.title}</h3>
                  <p className="text-sm text-[#475569] leading-relaxed">{srv.summary}</p>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* Workflow */}
        <section className="bg-[#F3F6FA] border-y border-[#D8E2EE] py-16 lg:py-20 px-4 lg:px-8">
          <div className="max-w-[1160px] mx-auto space-y-10">
            <div className="max-w-xl">
              <h2 className="text-2xl lg:text-3xl font-bold text-[#10243B]">Alur Kerja ArchonDigital</h2>
              <p className="text-sm lg:text-base text-[#475569] mt-2">
                Tahapan pengerjaan terukur dari pemetaan kebutuhan hingga website siap digunakan.
              </p>
            </div>
            <div className={`grid ${isMobile ? 'grid-cols-1' : isTablet ? 'grid-cols-2' : 'grid-cols-4'} gap-6`}>
              {WORKFLOW_STEPS.map((wf) => (
                <div key={wf.step} className="p-5 bg-white border border-[#D8E2EE] rounded-lg space-y-2">
                  <div className="text-sm font-mono font-bold text-[#0A7E8C] tabular-nums">{wf.step}</div>
                  <h3 className="text-base font-bold text-[#10243B]">{wf.title}</h3>
                  <p className="text-sm text-[#475569] leading-relaxed">{wf.description}</p>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* Showcase Demo / Concept */}
        <section className="bg-white py-16 lg:py-24 px-4 lg:px-8">
          <div className="max-w-[1160px] mx-auto space-y-10">
            <div className={`flex ${isMobile ? 'flex-col items-start' : 'flex-col md:flex-row md:items-end'} justify-between gap-4`}>
              <div className="max-w-xl">
                <h2 className="text-2xl lg:text-3xl font-bold text-[#10243B]">Showcase Demo & Proyek Internal</h2>
                <p className="text-sm lg:text-base text-[#475569] mt-2">
                  Eksplorasi desain dan arsitektur teknis internal kami. Setiap item diberi label Demo atau Concept secara transparan.
                </p>
              </div>
              <button
                type="button"
                onClick={() => onNavigate('portfolio')}
                className={`text-sm font-semibold text-[#0A7E8C] hover:underline ${inlineTouch} gap-1.5 shrink-0 cursor-pointer`}
              >
                <span>Buka semua portfolio</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>

            <div className={`grid ${grid3} gap-6`}>
              {PORTFOLIO_ITEMS.map((item) => (
                <article key={item.id} className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white flex flex-col">
                  <div className="aspect-[4/3] bg-[#F3F6FA] border-b border-[#D8E2EE]">
                    <img src={item.image} alt={item.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                  </div>
                  <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div className="space-y-2">
                      <div className="flex items-center gap-2 text-xs text-[#64748B]">
                        <span className="font-semibold text-[#0E7490] px-2 py-0.5 rounded border border-[#A5F3FC] bg-[#ECFEFF]">
                          {item.label}
                        </span>
                        <span aria-hidden="true">·</span>
                        <span>{item.category}</span>
                      </div>
                      <h3 className="text-lg font-bold text-[#10243B] leading-snug">{item.title}</h3>
                      <p className="text-sm text-[#475569] leading-relaxed">{item.summary}</p>
                    </div>
                    <div className="pt-3 border-t border-[#D8E2EE] flex items-center justify-between text-xs">
                      <span className="text-[#64748B] truncate">{item.stack.join(' · ')}</span>
                      <button
                        type="button"
                        onClick={() => onNavigate('portfolio')}
                        className={`${inlineTouch} font-semibold text-[#10243B] hover:text-[#0A7E8C] shrink-0 ml-2 cursor-pointer`}
                      >
                        Detail
                      </button>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          </div>
        </section>

        {/* Technical Approach (Dark Navy) */}
        <section className="bg-[#10243B] text-white py-16 lg:py-20 px-4 lg:px-8">
          <div className="max-w-[1160px] mx-auto space-y-10">
            <div className="max-w-2xl">
              <h2 className="text-2xl lg:text-3xl font-bold text-white">Pendekatan Kerja ArchonDigital</h2>
              <p className="text-sm lg:text-base text-[#CBD5E1] mt-2 leading-relaxed">
                Standar rekayasa yang kami terapkan agar website tidak hanya terlihat rapi saat peluncuran, tetapi juga aman dan mudah dikembangkan.
              </p>
            </div>
            <div className={`grid ${grid2} gap-6`}>
              {[
                { title: 'WordPress Native Block Theme', desc: 'Mengutamakan arsitektur Gutenberg dan theme.json tanpa ketergantungan page builder berat.' },
                { title: 'Keamanan & Validasi Terstandar', desc: 'Pemisahan konfigurasi sensitif, sanitasi input, escaping output, dan proteksi akses peran.' },
                { title: 'Struktur Konten Ramah SEO', desc: 'Hierarki heading H1–H6 yang rapi, breadcrumb jelas, serta kecepatan muat terukur.' },
                { title: 'Transparansi Ruang Lingkup', desc: 'Tanpa klaim fiktif atau biaya tersembunyi; infrastruktur domain dan VPS tetap atas nama Anda.' },
              ].map((pt) => (
                <div key={pt.title} className="p-6 rounded-lg bg-[#132942] border border-[#1E3552]">
                  <h3 className="text-base font-bold text-white mb-2">{pt.title}</h3>
                  <p className="text-sm text-[#CBD5E1] leading-relaxed">{pt.desc}</p>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* Digital Products Preview */}
        <section className="bg-[#F3F6FA] border-b border-[#D8E2EE] py-16 lg:py-20 px-4 lg:px-8">
          <div className="max-w-[1160px] mx-auto space-y-8">
            <div className={`flex ${isMobile ? 'flex-col items-start' : 'flex-col md:flex-row md:items-end'} justify-between gap-4`}>
              <div className="max-w-xl">
                <h2 className="text-2xl lg:text-3xl font-bold text-[#10243B]">Produk Digital Terstruktur</h2>
                <p className="text-sm lg:text-base text-[#475569] mt-2">
                  Template Block Theme, skrip konfigurasi VPS, dan kit otomasi yang disiapkan kompatibel dengan katalog WooCommerce.
                </p>
              </div>
              <button
                type="button"
                onClick={() => onNavigate('products')}
                className={`text-sm font-semibold text-[#0A7E8C] hover:underline ${inlineTouch} gap-1.5 shrink-0 cursor-pointer`}
              >
                <span>Lihat katalog produk</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>

            <div className={`grid ${grid3} gap-6`}>
              {PRODUCTS.map((prod) => (
                <div key={prod.slug} className="bg-white border border-[#D8E2EE] rounded-lg p-5 flex flex-col justify-between space-y-4">
                  <div className="space-y-2">
                    <div className="text-xs text-[#64748B]">{prod.category}</div>
                    <h3 className="text-base font-bold text-[#10243B]">{prod.title}</h3>
                    <p className="text-sm text-[#475569] leading-relaxed">{prod.summary}</p>
                  </div>
                  <div className="pt-3 border-t border-[#D8E2EE] flex items-center justify-between text-xs">
                    <span className="font-semibold text-[#10243B]">{prod.licenseSingle}</span>
                    <button type="button" onClick={() => onNavigate('products')} className={`${inlineTouch} font-semibold text-[#0A7E8C] hover:underline cursor-pointer`}>
                      Detail produk
                    </button>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </section>

        {/* Latest Articles + FAQ */}
        <section className="bg-white py-16 lg:py-24 px-4 lg:px-8">
          <div className="max-w-[1160px] mx-auto space-y-16">
            <div className="space-y-8">
              <div className={`flex ${isMobile ? 'flex-col items-start' : 'flex-col md:flex-row md:items-end'} justify-between gap-4`}>
                <div>
                  <h2 className="text-2xl lg:text-3xl font-bold text-[#10243B]">Artikel & Catatan Teknis Terbaru</h2>
                  <p className="text-sm text-[#475569] mt-1">Struktur artikel mendukung migrasi konten dari blog.archondigital.web.id.</p>
                </div>
                <button type="button" onClick={() => onNavigate('articles')} className={`${inlineTouch} text-sm font-semibold text-[#0A7E8C] hover:underline cursor-pointer`}>
                  Semua artikel
                </button>
              </div>
              <div className={`grid ${grid3} gap-6`}>
                {ARTICLES.map((art) => (
                  <article key={art.slug} className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white flex flex-col">
                    <div className="aspect-[4/3] bg-[#F3F6FA] border-b border-[#D8E2EE]">
                      <img src={art.image} alt={art.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                    </div>
                    <div className="p-5 flex-1 flex flex-col justify-between space-y-3">
                      <div className="space-y-2">
                        <div className="text-xs text-[#64748B]">
                          {art.category} · {art.date} · {art.readTime}
                        </div>
                        <h3 className="text-base font-bold text-[#10243B] leading-snug">{art.title}</h3>
                      </div>
                      <button
                        type="button"
                        onClick={() => {
                          setSelectedArticle(art);
                          onNavigate('articles');
                        }}
                        className={`${inlineTouch} text-xs font-semibold text-[#0A7E8C] hover:underline text-left cursor-pointer`}
                      >
                        Baca artikel
                      </button>
                    </div>
                  </article>
                ))}
              </div>
            </div>

            <div className="max-w-3xl space-y-6">
              <h2 className="text-2xl font-bold text-[#10243B]">Pertanyaan yang Sering Diajukan</h2>
              <FaqAccordion items={GENERAL_FAQS} />
            </div>
          </div>
        </section>

        {/* Closing CTA */}
        <section className="bg-[#0B1726] text-white py-16 px-4 lg:px-8 border-t border-[#1E3552]">
          <div className="max-w-3xl mx-auto text-center space-y-5">
            <h2 className="text-2xl lg:text-3xl font-bold text-white">Siap Merencanakan Website atau Sistem Bisnis Anda?</h2>
            <p className="text-sm lg:text-base text-[#CBD5E1] leading-relaxed">
              Sampaikan kebutuhan proyek Anda melalui formulir Client Brief atau diskusikan langsung melalui halaman konsultasi.
            </p>
            <div className={`flex ${isMobile ? 'flex-col' : 'flex-row justify-center'} gap-3 pt-2`}>
              <button
                type="button"
                onClick={() => onNavigate('client-brief')}
                className="px-6 min-h-[48px] bg-[#29D5E8] text-[#0B1726] text-sm font-bold rounded-md hover:bg-[#1EC2D6] cursor-pointer"
              >
                Isi Client Brief
              </button>
              <button
                type="button"
                onClick={() => onNavigate('contact')}
                className="px-6 min-h-[48px] border border-[#334E6E] text-white text-sm font-semibold rounded-md hover:bg-[#132942] cursor-pointer"
              >
                Hubungi Kami
              </button>
            </div>
          </div>
        </section>
      </div>
    );
  }

  // ---------------- 2. SERVICES ----------------
  if (page === 'services') {
    return (
      <div>
        <PageHeader
          breadcrumb={['Services']}
          title="Layanan Pengembangan Website & Solusi Teknologi"
          subtitle="Tujuh layanan inti yang dirancang untuk kebutuhan website UMKM, perusahaan, toko online, hingga infrastruktur server."
          onHome={() => onNavigate('homepage')}
          isMobile={isMobile}
        />

        <section className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-12">
          <div className="space-y-6">
            {SERVICES.map((srv) => (
              <div key={srv.id} className={`p-6 lg:p-8 border border-[#D8E2EE] rounded-lg bg-white grid ${isMobile ? 'grid-cols-1' : 'md:grid-cols-12'} gap-6 items-start`}>
                <div className={`${isMobile ? '' : 'md:col-span-5'} space-y-2`}>
                  <div className="text-xs font-mono font-bold text-[#0A7E8C]">{srv.number}</div>
                  <h2 className="text-xl font-bold text-[#10243B]">{srv.title}</h2>
                  <p className="text-sm text-[#475569] leading-relaxed">{srv.summary}</p>
                  <p className="text-xs text-[#64748B] pt-1">{srv.timelineEstimate}</p>
                </div>
                <div className={`${isMobile ? '' : 'md:col-span-7'} space-y-3`}>
                  <div className="text-sm font-semibold text-[#10243B]">Manfaat & Ruang Lingkup Pekerjaan</div>
                  <p className="text-sm text-[#475569]">{srv.benefit}</p>
                  <ul className="space-y-1.5 text-sm text-[#10243B]">
                    {srv.scope.map((sc) => (
                      <li key={sc} className="flex items-start gap-2">
                        <Check className="w-4 h-4 text-[#0A7E8C] mt-0.5 shrink-0" />
                        <span>{sc}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              </div>
            ))}
          </div>

          <div className={`p-8 rounded-lg bg-[#0B1726] text-white flex ${isMobile ? 'flex-col items-start' : 'flex-col md:flex-row md:items-center'} justify-between gap-6`}>
            <div className="space-y-1 max-w-xl">
              <h2 className="text-xl font-bold">Butuh Rekomendasi Layanan yang Tepat?</h2>
              <p className="text-sm text-[#CBD5E1]">Sampaikan target bisnis Anda agar kami bantu petakan prioritas teknis yang paling efisien.</p>
            </div>
            <button
              type="button"
              onClick={() => onNavigate('client-brief')}
              className={`px-6 ${isMobile ? 'min-h-[48px]' : 'min-h-[46px]'} bg-[#29D5E8] text-[#0B1726] text-sm font-bold rounded-md hover:bg-[#1EC2D6] shrink-0 cursor-pointer`}
            >
              Mulai Client Brief
            </button>
          </div>

          <div className="max-w-3xl space-y-4">
            <h2 className="text-xl font-bold text-[#10243B]">FAQ Layanan</h2>
            <FaqAccordion items={GENERAL_FAQS} />
          </div>
        </section>
      </div>
    );
  }

  // ---------------- 3. PORTFOLIO ----------------
  if (page === 'portfolio') {
    const categories = ['Semua', 'Website UMKM', 'E-Commerce', 'Sistem Custom', 'Infrastruktur'];
    const filtered = portfolioFilter === 'Semua' ? PORTFOLIO_ITEMS : PORTFOLIO_ITEMS.filter((p) => p.category === portfolioFilter);

    return (
      <div>
        <PageHeader
          breadcrumb={['Portfolio']}
          title="Portfolio, Demonstrasi & Konsep Internal"
          subtitle="Menampilkan proyek internal dan demonstrasi teknis ArchonDigital. Setiap item diberi penanda jelas antara Demo, Concept, atau Proyek Klien (bila tersedia)."
          onHome={() => onNavigate('homepage')}
          isMobile={isMobile}
        />

        <section className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-8">
          <div className="p-4 rounded-md border border-[#A5F3FC] bg-[#ECFEFF] text-[#0E7490] text-xs flex items-start gap-2.5">
            <Info className="w-4 h-4 shrink-0 mt-0.5" />
            <span>
              <strong>Catatan Transparansi:</strong> Seluruh entri di bawah saat ini berstatus <strong>Demo</strong> atau <strong>Concept</strong> internal untuk memperlihatkan standar arsitektur dan UI/UX kami.
            </span>
          </div>

          <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
            {categories.map((cat) => (
              <button
                key={cat}
                type="button"
                onClick={() => setPortfolioFilter(cat)}
                className={`px-4 ${btnTouch} rounded-md text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer transition-colors ${
                  portfolioFilter === cat
                    ? 'bg-[#10243B] text-white'
                    : 'bg-[#F3F6FA] text-[#475569] border border-[#D8E2EE] hover:text-[#10243B]'
                }`}
              >
                {cat}
              </button>
            ))}
          </div>

          {filtered.length === 0 ? (
            <div className="p-8 border border-[#D8E2EE] rounded-lg bg-[#F3F6FA] text-center space-y-2">
              <p className="text-sm font-semibold text-[#10243B]">Belum ada item pada kategori "{portfolioFilter}".</p>
              <button type="button" onClick={() => setPortfolioFilter('Semua')} className={`${inlineTouch} text-xs font-semibold text-[#0A7E8C] underline cursor-pointer`}>
                Tampilkan semua showcase
              </button>
            </div>
          ) : (
            <div className={`grid ${grid3} gap-6`}>
              {filtered.map((item) => (
                <article key={item.id} className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white flex flex-col">
                  <div className="aspect-[4/3] bg-[#F3F6FA] border-b border-[#D8E2EE]">
                    <img src={item.image} alt={item.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                  </div>
                  <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div className="space-y-2">
                      <div className="flex items-center gap-2 text-xs text-[#64748B]">
                        <span className="font-semibold text-[#0E7490] px-2 py-0.5 rounded border border-[#A5F3FC] bg-[#ECFEFF]">
                          {item.label}
                        </span>
                        <span>·</span>
                        <span>{item.category}</span>
                      </div>
                      <h2 className="text-lg font-bold text-[#10243B]">{item.title}</h2>
                      <p className="text-sm text-[#475569] leading-relaxed">{item.summary}</p>
                    </div>
                    <div className="pt-3 border-t border-[#D8E2EE] flex items-center justify-between">
                      <span className="text-xs text-[#64748B] truncate">{item.stack.join(' · ')}</span>
                      <button
                        type="button"
                        onClick={() => setSelectedProject(item)}
                        className={`${inlineTouch} text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] shrink-0 ml-2 cursor-pointer`}
                      >
                        Lihat Detail
                      </button>
                    </div>
                  </div>
                </article>
              ))}
            </div>
          )}
        </section>

        {selectedProject && (
          <div className="fixed inset-0 z-50 bg-[#0B1726]/65 flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div className="bg-white border border-[#D8E2EE] rounded-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-xl">
              <div className="p-5 border-b border-[#D8E2EE] flex items-center justify-between">
                <div className="flex items-center gap-2">
                  <span className="text-xs font-semibold text-[#0E7490] px-2 py-0.5 rounded border border-[#A5F3FC] bg-[#ECFEFF]">
                    {selectedProject.label}
                  </span>
                  <span className="text-xs text-[#64748B]">{selectedProject.category}</span>
                </div>
                <button
                  type="button"
                  onClick={() => setSelectedProject(null)}
                  aria-label="Tutup detail"
                  className={`${isMobile ? 'w-12 h-12' : 'w-11 h-11'} rounded-md inline-flex items-center justify-center hover:bg-[#F3F6FA] cursor-pointer`}
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
              <div className="p-6 space-y-5">
                <div className="aspect-[16/9] rounded-lg overflow-hidden border border-[#D8E2EE]">
                  <img src={selectedProject.image} alt={selectedProject.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                </div>
                <h2 className="text-2xl font-bold text-[#10243B]">{selectedProject.title}</h2>
                <p className="text-sm text-[#475569] leading-relaxed">{selectedProject.architectureNote}</p>
                <div>
                  <h3 className="text-sm font-bold text-[#10243B] mb-2">Poin Arsitektur & Fitur</h3>
                  <ul className="space-y-1.5 text-sm text-[#475569]">
                    {selectedProject.highlights.map((h) => (
                      <li key={h} className="flex items-start gap-2">
                        <Check className="w-4 h-4 text-[#0A7E8C] mt-0.5 shrink-0" />
                        <span>{h}</span>
                      </li>
                    ))}
                  </ul>
                </div>
                <div className="pt-4 border-t border-[#D8E2EE] flex flex-wrap items-center justify-between gap-3">
                  <div className="text-xs text-[#64748B]">Teknologi: {selectedProject.stack.join(' · ')}</div>
                  <button
                    type="button"
                    onClick={() => {
                      setSelectedProject(null);
                      onNavigate('client-brief');
                    }}
                    className={`px-4 ${btnTouch} bg-[#10243B] text-white text-xs font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}
                  >
                    Ajukan Proyek Serupa
                  </button>
                </div>
              </div>
            </div>
          </div>
        )}
      </div>
    );
  }

  // ---------------- 4. PRICING ----------------
  if (page === 'pricing') {
    return (
      <div>
        <PageHeader
          breadcrumb={['Pricing']}
          title="Paket Layanan & Struktur Estimasi"
          subtitle="Struktur paket awal sebagai acuan ruang lingkup. Nilai biaya bersifat placeholder dan ditetapkan resmi setelah evaluasi kebutuhan."
          onHome={() => onNavigate('homepage')}
          isMobile={isMobile}
        />

        <section className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-12">
          <div className="p-4 rounded-md border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309] text-xs flex items-start gap-2.5">
            <Info className="w-4 h-4 shrink-0 mt-0.5" />
            <span>
              <strong>Penanda Harga Tahap 2:</strong> Nominal paket di bawah masih berstatus placeholder dan belum final. Penawaran resmi disesuaikan dengan fitur dan ruang lingkup Client Brief.
            </span>
          </div>

          <div className={`grid ${grid3} gap-6`}>
            {PRICING_PACKAGES.map((pkg) => (
              <div
                key={pkg.id}
                className={`p-6 rounded-lg bg-white flex flex-col justify-between space-y-6 ${
                  pkg.recommended ? 'border-2 border-[#10243B]' : 'border border-[#D8E2EE]'
                }`}
              >
                <div className="space-y-3">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-medium text-[#64748B]">{pkg.audience}</span>
                    {pkg.recommended && (
                      <span className="text-[11px] font-semibold text-[#10243B] bg-[#F3F6FA] border border-[#D8E2EE] px-2 py-0.5 rounded">
                        Rekomendasi
                      </span>
                    )}
                  </div>
                  <h2 className="text-xl font-bold text-[#10243B]">{pkg.name}</h2>
                  <div className="text-lg font-extrabold text-[#10243B] tabular-nums">{pkg.pricePlaceholder}</div>
                  <ul className="space-y-2 pt-3 border-t border-[#D8E2EE] text-sm text-[#475569]">
                    {pkg.scope.map((s) => (
                      <li key={s} className="flex items-start gap-2">
                        <Check className="w-4 h-4 text-[#0A7E8C] mt-0.5 shrink-0" />
                        <span>{s}</span>
                      </li>
                    ))}
                  </ul>
                </div>

                <button
                  type="button"
                  onClick={() => onNavigate('client-brief')}
                  className={`w-full ${btnTouch} rounded-md text-sm font-semibold cursor-pointer transition-colors ${
                    pkg.recommended
                      ? 'bg-[#10243B] text-white hover:bg-[#1A3658]'
                      : 'border border-[#B9C7D9] text-[#10243B] hover:bg-[#F3F6FA]'
                  }`}
                >
                  Konsultasi Paket
                </button>
              </div>
            ))}
          </div>

          <div className="space-y-4">
            <h2 className="text-xl font-bold text-[#10243B]">Perbandingan Paket</h2>
            <div className="border border-[#D8E2EE] rounded-lg overflow-x-auto bg-white">
              <table className="w-full text-left text-sm min-w-[640px]">
                <thead className="bg-[#F3F6FA] border-b border-[#D8E2EE] text-xs text-[#475569]">
                  <tr>
                    <th className="px-5 py-3.5 font-semibold">Aspek</th>
                    <th className="px-5 py-3.5 font-semibold">Landing Page UMKM</th>
                    <th className="px-5 py-3.5 font-semibold">Company Profile</th>
                    <th className="px-5 py-3.5 font-semibold">E-Commerce / Custom</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#D8E2EE]">
                  {PRICING_COMPARISON.map((row) => (
                    <tr key={row.feature}>
                      <td className="px-5 py-3.5 font-semibold text-[#10243B]">{row.feature}</td>
                      <td className="px-5 py-3.5 text-[#475569]">{row.landing}</td>
                      <td className="px-5 py-3.5 text-[#475569]">{row.company}</td>
                      <td className="px-5 py-3.5 text-[#475569]">{row.custom}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>

          <div className="p-6 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE] space-y-2">
            <h3 className="text-base font-bold text-[#10243B]">Informasi Biaya Tambahan (Opsional)</h3>
            <p className="text-sm text-[#475569] leading-relaxed">
              Pembelian domain (.id / .com), sewa server/VPS, lisensi plugin berbayar pihak ketiga (bila dibutuhkan), serta integrasi API eksternal di luar ruang lingkup dasar akan diinformasikan secara terpisah dan transparan sebelum pengerjaan dimulai.
            </p>
          </div>

          <div className="max-w-3xl space-y-4">
            <h2 className="text-xl font-bold text-[#10243B]">FAQ Harga & Ruang Lingkup</h2>
            <FaqAccordion items={GENERAL_FAQS} />
          </div>
        </section>
      </div>
    );
  }

  // ---------------- 5. ARTICLES & DETAIL ----------------
  if (page === 'articles') {
    if (selectedArticle) {
      const related = ARTICLES.filter((a) => a.slug !== selectedArticle.slug);
      return (
        <div className="bg-white">
          <div className="max-w-[1160px] mx-auto px-4 lg:px-8 py-10">
            <Breadcrumb items={['Articles', selectedArticle.category, selectedArticle.title]} onHome={() => onNavigate('homepage')} isMobile={isMobile} />
            <button
              type="button"
              onClick={() => setSelectedArticle(null)}
              className={`${inlineTouch} gap-1.5 text-xs font-semibold text-[#0A7E8C] hover:underline mb-4 cursor-pointer`}
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Kembali ke daftar artikel</span>
            </button>

            <div className={`grid ${isDesktop ? 'grid-cols-12 gap-10' : 'grid-cols-1 gap-8'} items-start`}>
              <article className={isDesktop ? 'col-span-8 space-y-6 max-w-[740px]' : 'space-y-6'}>
                <header className="space-y-3">
                  <div className="text-xs text-[#64748B]">
                    {selectedArticle.category} · {selectedArticle.date} · {selectedArticle.readTime} · {selectedArticle.author}
                  </div>
                  <h1 className="text-3xl lg:text-4xl font-extrabold text-[#10243B] leading-tight">
                    {selectedArticle.title}
                  </h1>
                  <p className="text-base text-[#475569] leading-relaxed">{selectedArticle.excerpt}</p>
                </header>

                <div className="aspect-[16/9] rounded-lg overflow-hidden border border-[#D8E2EE]">
                  <img src={selectedArticle.image} alt={selectedArticle.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                </div>

                {!isDesktop && (
                  <div className="p-4 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE] space-y-2">
                    <div className="text-xs font-bold text-[#10243B]">Daftar Isi</div>
                    <ul className="space-y-1.5 text-xs text-[#475569]">
                      {selectedArticle.toc.map((t) => (
                        <li key={t.id}>• {t.label}</li>
                      ))}
                    </ul>
                  </div>
                )}

                <div className="space-y-6 pt-2">
                  {selectedArticle.sections.map((sec) => (
                    <section key={sec.id} id={sec.id} className="space-y-2">
                      <h2 className="text-xl font-bold text-[#10243B]">{sec.heading}</h2>
                      <p className="text-base text-[#334155] leading-[1.7]">{sec.body}</p>
                    </section>
                  ))}
                </div>

                <div className="p-5 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div>
                    <div className="text-sm font-bold text-[#10243B]">Butuh implementasi teknis untuk topik ini?</div>
                    <p className="text-xs text-[#475569] mt-0.5">Diskusikan kebutuhan website atau server Anda bersama tim ArchonDigital.</p>
                  </div>
                  <button type="button" onClick={() => onNavigate('client-brief')} className={`px-4 ${btnTouch} bg-[#10243B] text-white text-xs font-semibold rounded-md shrink-0 cursor-pointer`}>
                    Mulai Brief
                  </button>
                </div>
              </article>

              {isDesktop && (
                <aside className="col-span-4 sticky top-24 space-y-6">
                  <div className="p-5 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE] space-y-3">
                    <div className="text-sm font-bold text-[#10243B]">Daftar Isi Artikel</div>
                    <ul className="space-y-2 text-xs text-[#475569]">
                      {selectedArticle.toc.map((t) => (
                        <li key={t.id} className="hover:text-[#0A7E8C]">
                          <a href={`#${t.id}`}>{t.label}</a>
                        </li>
                      ))}
                    </ul>
                  </div>
                </aside>
              )}
            </div>

            <div className="mt-14 pt-10 border-t border-[#D8E2EE] space-y-6">
              <h2 className="text-xl font-bold text-[#10243B]">Artikel Terkait</h2>
              <div className={`grid ${grid2} gap-6`}>
                {related.map((r) => (
                  <div key={r.slug} className="p-5 border border-[#D8E2EE] rounded-lg flex flex-col justify-between gap-3">
                    <div>
                      <div className="text-xs text-[#64748B]">{r.category} · {r.date}</div>
                      <h3 className="text-base font-bold text-[#10243B] mt-1">{r.title}</h3>
                    </div>
                    <button type="button" onClick={() => setSelectedArticle(r)} className={`${inlineTouch} text-xs font-semibold text-[#0A7E8C] hover:underline text-left cursor-pointer`}>
                      Baca artikel
                    </button>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      );
    }

    const categories = ['Semua', 'WordPress', 'Server & VPS', 'SEO Teknis', 'Otomasi'];
    const filteredArticles = ARTICLES.filter((a) => {
      const matchCat = articleCategory === 'Semua' || a.category === articleCategory;
      const matchSearch = a.title.toLowerCase().includes(articleSearch.toLowerCase()) || a.excerpt.toLowerCase().includes(articleSearch.toLowerCase());
      return matchCat && matchSearch;
    });
    const featured = ARTICLES.find((a) => a.featured) ?? ARTICLES[0];

    return (
      <div>
        <PageHeader
          breadcrumb={['Articles']}
          title="Artikel & Dokumentasi Teknis"
          subtitle="Catatan rekayasa web, WordPress Block Theme, SEO teknis, dan server. Dirancang mendukung migrasi penuh arsip dari blog.archondigital.web.id."
          onHome={() => onNavigate('homepage')}
          isMobile={isMobile}
        />

        <section className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-10">
          {/* Featured Article */}
          <div className={`border border-[#D8E2EE] rounded-lg overflow-hidden bg-white grid ${isDesktop ? 'grid-cols-12' : 'grid-cols-1'}`}>
            <div className={`${isDesktop ? 'col-span-5' : ''} aspect-[4/3] bg-[#F3F6FA]`}>
              <img src={featured.image} alt={featured.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
            </div>
            <div className={`${isDesktop ? 'col-span-7' : ''} p-6 lg:p-8 flex flex-col justify-center space-y-3`}>
              <div className="text-xs text-[#0A7E8C] font-semibold">Artikel Pilihan · {featured.category} · {featured.date}</div>
              <h2 className="text-2xl font-bold text-[#10243B] leading-snug">{featured.title}</h2>
              <p className="text-sm text-[#475569] leading-relaxed">{featured.excerpt}</p>
              <div className="pt-2">
                <button
                  type="button"
                  onClick={() => setSelectedArticle(featured)}
                  className={`px-4 ${btnTouch} bg-[#10243B] text-white text-xs font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}
                >
                  Baca Artikel Lengkap
                </button>
              </div>
            </div>
          </div>

          {/* Search & Category Filter */}
          <div className={`flex ${isMobile ? 'flex-col' : 'flex-col md:flex-row md:items-center'} justify-between gap-4`}>
            <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
              {categories.map((c) => (
                <button
                  key={c}
                  type="button"
                  onClick={() => setArticleCategory(c)}
                  className={`px-3.5 ${btnTouch} rounded-md text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer ${
                    articleCategory === c ? 'bg-[#10243B] text-white' : 'bg-[#F3F6FA] text-[#475569] border border-[#D8E2EE]'
                  }`}
                >
                  {c}
                </button>
              ))}
            </div>
            <div className={`relative ${isMobile ? 'w-full' : 'w-full md:w-72'}`}>
              <Search className="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="search"
                value={articleSearch}
                onChange={(e) => setArticleSearch(e.target.value)}
                placeholder="Cari judul atau topik..."
                aria-label="Cari artikel"
                className={`w-full ${inputTouch} pl-9 pr-3 text-sm border border-[#B9C7D9] rounded-md bg-white`}
              />
            </div>
          </div>

          {filteredArticles.length === 0 ? (
            <div className="p-8 border border-[#D8E2EE] rounded-lg bg-[#F3F6FA] text-center space-y-2">
              <p className="text-sm font-semibold text-[#10243B]">Tidak ada artikel yang cocok dengan pencarian Anda.</p>
              <button
                type="button"
                onClick={() => {
                  setArticleCategory('Semua');
                  setArticleSearch('');
                }}
                className={`${inlineTouch} text-xs font-semibold text-[#0A7E8C] underline cursor-pointer`}
              >
                Reset filter artikel
              </button>
            </div>
          ) : (
            <div className={`grid ${grid3} gap-6`}>
              {filteredArticles.map((art) => (
                <article key={art.slug} className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white flex flex-col">
                  <div className="aspect-[4/3] bg-[#F3F6FA] border-b border-[#D8E2EE]">
                    <img src={art.image} alt={art.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                  </div>
                  <div className="p-5 flex-1 flex flex-col justify-between space-y-3">
                    <div className="space-y-2">
                      <div className="text-xs text-[#64748B]">
                        {art.category} · {art.date} · {art.readTime}
                      </div>
                      <h3 className="text-base font-bold text-[#10243B]">{art.title}</h3>
                      <p className="text-sm text-[#475569] leading-relaxed">{art.excerpt}</p>
                    </div>
                    <button
                      type="button"
                      onClick={() => setSelectedArticle(art)}
                      className={`${inlineTouch} text-xs font-semibold text-[#0A7E8C] hover:underline text-left cursor-pointer`}
                    >
                      Baca artikel & TOC
                    </button>
                  </div>
                </article>
              ))}
            </div>
          )}
        </section>
      </div>
    );
  }

  // ---------------- 6. PRODUCTS & DETAIL ----------------
  if (page === 'products') {
    if (selectedProduct) {
      return (
        <div className="bg-white">
          <div className="max-w-[1160px] mx-auto px-4 lg:px-8 py-10 space-y-10">
            <div>
              <Breadcrumb items={['Products', selectedProduct.category, selectedProduct.title]} onHome={() => onNavigate('homepage')} isMobile={isMobile} />
              <button
                type="button"
                onClick={() => {
                  setSelectedProduct(null);
                  setCartFeedback(false);
                }}
                className={`${inlineTouch} gap-1.5 text-xs font-semibold text-[#0A7E8C] hover:underline cursor-pointer`}
              >
                <ArrowLeft className="w-3.5 h-3.5" />
                <span>Kembali ke katalog produk</span>
              </button>
            </div>

            <div className={`grid ${isDesktop ? 'grid-cols-12 gap-10' : 'grid-cols-1 gap-8'} items-start`}>
              <div className={`${isDesktop ? 'col-span-6' : ''} aspect-[4/3] rounded-lg overflow-hidden border border-[#D8E2EE] bg-[#F3F6FA]`}>
                <img src={selectedProduct.image} alt={selectedProduct.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
              </div>

              <div className={`${isDesktop ? 'col-span-6' : ''} space-y-5`}>
                <div>
                  <div className="text-xs text-[#64748B]">{selectedProduct.category} · {selectedProduct.compatibility}</div>
                  <h1 className="text-2xl lg:text-3xl font-extrabold text-[#10243B] mt-1">{selectedProduct.title}</h1>
                  <div className="text-xl font-bold text-[#10243B] mt-3 tabular-nums">
                    {selectedLicense === 'single' ? selectedProduct.licenseSingle : selectedProduct.licenseMulti}
                  </div>
                  <p className="text-xs text-[#B45309] mt-1">{selectedProduct.priceNote}</p>
                </div>

                <p className="text-sm text-[#475569] leading-relaxed">{selectedProduct.summary}</p>

                <div className="space-y-2">
                  <div className="text-xs font-semibold text-[#10243B]">Pilih Lisensi</div>
                  <div className="grid grid-cols-2 gap-3">
                    {[
                      { id: 'single' as const, label: 'Single Site License' },
                      { id: 'multi' as const, label: 'Multi Site License' },
                    ].map((lic) => (
                      <button
                        key={lic.id}
                        type="button"
                        onClick={() => setSelectedLicense(lic.id)}
                        className={`p-3 ${btnTouch} rounded-md border text-xs font-semibold text-left cursor-pointer ${
                          selectedLicense === lic.id ? 'border-[#10243B] bg-[#F3F6FA] text-[#10243B]' : 'border-[#D8E2EE] text-[#475569]'
                        }`}
                      >
                        {lic.label}
                      </button>
                    ))}
                  </div>
                </div>

                <div className="pt-2 space-y-2">
                  <button
                    type="button"
                    onClick={() => setCartFeedback(true)}
                    className="w-full min-h-[48px] bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer"
                  >
                    Beli Produk (Pola Siap WooCommerce)
                  </button>
                  {cartFeedback && (
                    <div className="p-3 rounded-md border border-[#A5F3FC] bg-[#ECFEFF] text-[#0E7490] text-xs">
                      Pratinjau UI Tahap 2: Alur checkout WooCommerce & pembayaran akan dihubungkan pada tahap implementasi berikutnya.
                    </div>
                  )}
                </div>
              </div>
            </div>

            <div className="border-t border-[#D8E2EE] pt-8 space-y-4">
              <div className="flex gap-4 border-b border-[#D8E2EE] overflow-x-auto">
                {[
                  { id: 'desc' as const, label: 'Spesifikasi Produk' },
                  { id: 'license' as const, label: 'Informasi Lisensi' },
                  { id: 'reqs' as const, label: 'Persyaratan Teknis' },
                ].map((t) => (
                  <button
                    key={t.id}
                    type="button"
                    onClick={() => setProductTab(t.id)}
                    className={`${btnTouch} px-1 text-sm font-semibold border-b-2 whitespace-nowrap cursor-pointer ${
                      productTab === t.id ? 'border-[#29D5E8] text-[#10243B]' : 'border-transparent text-[#64748B]'
                    }`}
                  >
                    {t.label}
                  </button>
                ))}
              </div>
              {productTab === 'desc' && (
                <ul className="space-y-2 text-sm text-[#475569]">
                  {selectedProduct.specs.map((sp) => (
                    <li key={sp} className="flex items-start gap-2">
                      <Check className="w-4 h-4 text-[#0A7E8C] mt-0.5 shrink-0" />
                      <span>{sp}</span>
                    </li>
                  ))}
                </ul>
              )}
              {productTab === 'license' && (
                <p className="text-sm text-[#475569] leading-relaxed max-w-2xl">
                  Single Site berlaku untuk 1 domain produksi aktif; Multi Site berlaku hingga 5 domain proyek. Pembaruan keamanan dan dokumentasi diberikan sesuai periode lisensi yang ditetapkan saat peluncuran WooCommerce.
                </p>
              )}
              {productTab === 'reqs' && (
                <p className="text-sm text-[#475569] leading-relaxed max-w-2xl">
                  Kompatibilitas: {selectedProduct.compatibility}. Tidak memerlukan page builder tambahan yang memberatkan.
                </p>
              )}
            </div>
          </div>
        </div>
      );
    }

    const categories = ['Semua', 'Template WordPress', 'Panduan Teknis', 'Otomasi'];
    const filteredProducts = PRODUCTS.filter((p) => {
      const matchCat = productCategory === 'Semua' || p.category === productCategory;
      const matchSearch = p.title.toLowerCase().includes(productSearch.toLowerCase()) || p.summary.toLowerCase().includes(productSearch.toLowerCase());
      return matchCat && matchSearch;
    });

    return (
      <div>
        <PageHeader
          breadcrumb={['Products']}
          title="Katalog Produk Digital ArchonDigital"
          subtitle="Komponen WordPress Block Theme, skrip setup server, dan kit otomasi dengan pola tampilan yang kompatibel dengan WooCommerce."
          onHome={() => onNavigate('homepage')}
          isMobile={isMobile}
        />

        <section className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-8">
          <div className={`flex ${isMobile ? 'flex-col' : 'flex-col md:flex-row md:items-center'} justify-between gap-4`}>
            <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
              {categories.map((c) => (
                <button
                  key={c}
                  type="button"
                  onClick={() => setProductCategory(c)}
                  className={`px-3.5 ${btnTouch} rounded-md text-xs font-semibold whitespace-nowrap shrink-0 cursor-pointer ${
                    productCategory === c ? 'bg-[#10243B] text-white' : 'bg-[#F3F6FA] text-[#475569] border border-[#D8E2EE]'
                  }`}
                >
                  {c}
                </button>
              ))}
            </div>
            <div className={`relative ${isMobile ? 'w-full' : 'w-full md:w-72'}`}>
              <Search className="w-4 h-4 text-[#64748B] absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="search"
                value={productSearch}
                onChange={(e) => setProductSearch(e.target.value)}
                placeholder="Cari produk digital..."
                aria-label="Cari produk"
                className={`w-full ${inputTouch} pl-9 pr-3 text-sm border border-[#B9C7D9] rounded-md bg-white`}
              />
            </div>
          </div>

          <div className={`grid ${grid3} gap-6`}>
            {filteredProducts.map((prod) => (
              <article key={prod.slug} className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white flex flex-col">
                <div className="aspect-[4/3] bg-[#F3F6FA] border-b border-[#D8E2EE]">
                  <img src={prod.image} alt={prod.title} referrerPolicy="no-referrer" className="w-full h-full object-cover" />
                </div>
                <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                  <div className="space-y-2">
                    <div className="text-xs text-[#64748B]">{prod.category}</div>
                    <h2 className="text-lg font-bold text-[#10243B]">{prod.title}</h2>
                    <p className="text-sm text-[#475569] leading-relaxed">{prod.summary}</p>
                  </div>
                  <div className="pt-3 border-t border-[#D8E2EE] flex items-center justify-between">
                    <span className="text-xs font-bold text-[#10243B] tabular-nums">{prod.licenseSingle}</span>
                    <button
                      type="button"
                      onClick={() => setSelectedProduct(prod)}
                      className={`px-3.5 ${btnTouch} bg-[#10243B] text-white text-xs font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}
                    >
                      Lihat Produk
                    </button>
                  </div>
                </div>
              </article>
            ))}
          </div>
        </section>
      </div>
    );
  }

  // ---------------- 7. CLIENT BRIEF ----------------
  if (page === 'client-brief') {
    const handleBriefSubmit = (e: React.FormEvent) => {
      e.preventDefault();
      if (!briefForm.consent) {
        setBriefError('Mohon centang persetujuan pengiriman sebelum melanjutkan.');
        return;
      }
      setBriefError('');
      setBriefSubmitted(true);
    };

    return (
      <div>
        <PageHeader
          breadcrumb={['Client Brief']}
          title="Formulir Client Brief Proyek"
          subtitle="Ceritakan kebutuhan website atau sistem Anda secara singkat dalam 3 langkah agar kami dapat menyiapkan estimasi teknis yang akurat."
          onHome={() => onNavigate('homepage')}
          isMobile={isMobile}
        />

        <section className="max-w-[740px] mx-auto px-4 lg:px-8 py-12">
          {briefSubmitted ? (
            <div className="p-8 border border-[#BBF7D0] bg-[#ECFDF5] rounded-lg space-y-4">
              <h2 className="text-xl font-bold text-[#15803D]">Pratinjau Pengiriman Client Brief Berhasil</h2>
              <p className="text-sm text-[#10243B] leading-relaxed">
                Terima kasih, <strong>{briefForm.name || 'Calon Klien'}</strong>. Pada implementasi portal penuh (Tahap 3+), ringkasan kebutuhan untuk layanan <strong>{briefForm.service}</strong> akan langsung tercatat di Client Dashboard dan diteruskan ke tim ArchonDigital.
              </p>
              <div className="flex flex-wrap gap-3 pt-2">
                <button
                  type="button"
                  onClick={() => {
                    setBriefSubmitted(false);
                    setBriefStep(1);
                  }}
                  className={`px-4 ${btnTouch} border border-[#15803D] text-[#15803D] text-xs font-semibold rounded-md cursor-pointer`}
                >
                  Uji Formulir Lagi
                </button>
                <button
                  type="button"
                  onClick={() => onNavigate('client-dashboard')}
                  className={`px-4 ${btnTouch} bg-[#10243B] text-white text-xs font-semibold rounded-md cursor-pointer`}
                >
                  Lihat Konsep Client Dashboard
                </button>
              </div>
            </div>
          ) : (
            <form onSubmit={handleBriefSubmit} className="border border-[#D8E2EE] rounded-lg bg-white p-6 lg:p-8 space-y-6">
              {/* Step Indicator */}
              <div className="grid grid-cols-3 gap-2 pb-4 border-b border-[#D8E2EE]">
                {[
                  { num: 1 as const, label: '1. Kontak & Layanan' },
                  { num: 2 as const, label: '2. Kebutuhan & Waktu' },
                  { num: 3 as const, label: '3. Referensi & Kirim' },
                ].map((st) => (
                  <button
                    key={st.num}
                    type="button"
                    onClick={() => setBriefStep(st.num)}
                    className={`py-2 px-2 ${btnTouch} rounded text-xs font-semibold text-left cursor-pointer ${
                      briefStep === st.num ? 'bg-[#10243B] text-white' : 'bg-[#F3F6FA] text-[#475569]'
                    }`}
                  >
                    {st.label}
                  </button>
                ))}
              </div>

              {briefStep === 1 && (
                <div className="space-y-4">
                  <div>
                    <label htmlFor="brief-name" className="block text-sm font-medium text-[#10243B] mb-1.5">Nama Lengkap</label>
                    <input
                      id="brief-name"
                      type="text"
                      required
                      value={briefForm.name}
                      onChange={(e) => setBriefForm({ ...briefForm, name: e.target.value })}
                      placeholder="Contoh: Budi Santoso"
                      className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                    />
                  </div>
                  <div className={`grid ${grid2} gap-4`}>
                    <div>
                      <label htmlFor="brief-email" className="block text-sm font-medium text-[#10243B] mb-1.5">Email</label>
                      <input
                        id="brief-email"
                        type="email"
                        required
                        value={briefForm.email}
                        onChange={(e) => setBriefForm({ ...briefForm, email: e.target.value })}
                        placeholder="nama@bisnis.co.id"
                        className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                      />
                    </div>
                    <div>
                      <label htmlFor="brief-wa" className="block text-sm font-medium text-[#10243B] mb-1.5">Nomor WhatsApp</label>
                      <input
                        id="brief-wa"
                        type="tel"
                        required
                        value={briefForm.whatsapp}
                        onChange={(e) => setBriefForm({ ...briefForm, whatsapp: e.target.value })}
                        placeholder="08xxxxxxxxxx"
                        className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                      />
                    </div>
                  </div>
                  <div>
                    <label htmlFor="brief-service" className="block text-sm font-medium text-[#10243B] mb-1.5">Jenis Layanan Utama</label>
                    <select
                      id="brief-service"
                      value={briefForm.service}
                      onChange={(e) => setBriefForm({ ...briefForm, service: e.target.value })}
                      className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md bg-white`}
                    >
                      {SERVICES.map((s) => (
                        <option key={s.id} value={s.title}>{s.title}</option>
                      ))}
                    </select>
                  </div>
                  <div className="pt-2 flex justify-end">
                    <button
                      type="button"
                      onClick={() => setBriefStep(2)}
                      className={`px-5 ${btnTouch} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}
                    >
                      Lanjut ke Langkah 2
                    </button>
                  </div>
                </div>
              )}

              {briefStep === 2 && (
                <div className="space-y-4">
                  <div>
                    <label htmlFor="brief-goal" className="block text-sm font-medium text-[#10243B] mb-1.5">Ringkasan Kebutuhan Proyek</label>
                    <textarea
                      id="brief-goal"
                      rows={4}
                      value={briefForm.goal}
                      onChange={(e) => setBriefForm({ ...briefForm, goal: e.target.value })}
                      placeholder="Jelaskan profil usaha singkat, halaman atau fitur utama yang diperlukan..."
                      className="w-full p-3.5 text-sm border border-[#B9C7D9] rounded-md"
                    />
                  </div>
                  <div className={`grid ${grid2} gap-4`}>
                    <div>
                      <label htmlFor="brief-budget" className="block text-sm font-medium text-[#10243B] mb-1.5">Kisaran Anggaran</label>
                      <select
                        id="brief-budget"
                        value={briefForm.budget}
                        onChange={(e) => setBriefForm({ ...briefForm, budget: e.target.value })}
                        className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md bg-white`}
                      >
                        <option>Belum ditentukan (butuh estimasi)</option>
                        <option>Skala UMKM Dasar</option>
                        <option>Skala Perusahaan Menengah</option>
                        <option>Skala Sistem Web Custom</option>
                      </select>
                    </div>
                    <div>
                      <label htmlFor="brief-time" className="block text-sm font-medium text-[#10243B] mb-1.5">Target Waktu</label>
                      <select
                        id="brief-time"
                        value={briefForm.timeline}
                        onChange={(e) => setBriefForm({ ...briefForm, timeline: e.target.value })}
                        className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md bg-white`}
                      >
                        <option>Mendesak (1–2 minggu)</option>
                        <option>Normal (3–5 minggu)</option>
                        <option>Fleksibel / Bertahap</option>
                      </select>
                    </div>
                  </div>
                  <div className="pt-2 flex justify-between">
                    <button type="button" onClick={() => setBriefStep(1)} className={`px-4 ${btnTouch} border border-[#B9C7D9] rounded-md text-sm font-semibold cursor-pointer`}>
                      Kembali
                    </button>
                    <button type="button" onClick={() => setBriefStep(3)} className={`px-5 ${btnTouch} bg-[#10243B] text-white text-sm font-semibold rounded-md cursor-pointer`}>
                      Lanjut ke Langkah 3
                    </button>
                  </div>
                </div>
              )}

              {briefStep === 3 && (
                <div className="space-y-4">
                  <div>
                    <label htmlFor="brief-ref" className="block text-sm font-medium text-[#10243B] mb-1.5">Tautan Referensi Website (Opsional)</label>
                    <input
                      id="brief-ref"
                      type="url"
                      value={briefForm.reference}
                      onChange={(e) => setBriefForm({ ...briefForm, reference: e.target.value })}
                      placeholder="https://contoh-referensi.com"
                      className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                    />
                  </div>
                  <label className={`flex items-start gap-2.5 text-sm text-[#475569] cursor-pointer pt-2 ${btnTouch}`}>
                    <input
                      type="checkbox"
                      checked={briefForm.consent}
                      onChange={(e) => {
                        setBriefForm({ ...briefForm, consent: e.target.checked });
                        setBriefError('');
                      }}
                      className="mt-1 w-4 h-4 rounded border-[#B9C7D9]"
                    />
                    <span>Saya menyetujui data brief di atas digunakan tim ArchonDigital untuk meninjau kebutuhan proyek dan menghubungi saya kembali.</span>
                  </label>
                  {briefError && <p className="text-xs font-medium text-[#B91C1C]">{briefError}</p>}
                  <div className="pt-2 flex justify-between">
                    <button type="button" onClick={() => setBriefStep(2)} className={`px-4 ${btnTouch} border border-[#B9C7D9] rounded-md text-sm font-semibold cursor-pointer`}>
                      Kembali
                    </button>
                    <button type="submit" className={`px-6 ${btnTouch} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}>
                      Kirim Client Brief
                    </button>
                  </div>
                </div>
              )}
            </form>
          )}
        </section>
      </div>
    );
  }

  // ---------------- 9. CONTACT ----------------
  return (
    <div>
      <PageHeader
        breadcrumb={['Contact']}
        title="Hubungi & Konsultasi ArchonDigital"
        subtitle="Diskusikan kebutuhan website, sistem web, atau pengelolaan server bisnis Anda tanpa komitmen awal."
        onHome={() => onNavigate('homepage')}
        isMobile={isMobile}
      />

      <section className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-12">
        <div className={`grid ${isDesktop ? 'grid-cols-12 gap-10' : 'grid-cols-1 gap-8'}`}>
          <div className={`${isDesktop ? 'col-span-5' : ''} space-y-6`}>
            <div className="p-6 rounded-lg border border-[#D8E2EE] bg-[#F3F6FA] space-y-4">
              <h2 className="text-lg font-bold text-[#10243B]">Informasi Kontak</h2>
              <div className="space-y-2 text-sm text-[#475569]">
                <div><strong className="text-[#10243B]">Website:</strong> archondigital.web.id</div>
                <div><strong className="text-[#10243B]">Email:</strong> kontak@archondigital.web.id</div>
                <div><strong className="text-[#10243B]">Jam Operasional:</strong> Senin–Jumat, 09.00–17.00 WIB (Placeholder — dapat disesuaikan)</div>
              </div>
              <a
                href="#whatsapp-konsultasi"
                onClick={(e) => {
                  e.preventDefault();
                  onNavigate('client-brief');
                }}
                className={`w-full ${btnTouch} px-4 bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] inline-flex items-center justify-center gap-2`}
              >
                <MessageCircle className="w-4 h-4 text-[#29D5E8]" />
                <span>Konsultasi via WhatsApp / Brief</span>
              </a>
            </div>
          </div>

          <div className={`${isDesktop ? 'col-span-7' : ''}`}>
            {contactSent ? (
              <div className="p-6 border border-[#BBF7D0] bg-[#ECFDF5] rounded-lg space-y-3">
                <h2 className="text-lg font-bold text-[#15803D]">Pesan Konsultasi Terkirim (Pratinjau)</h2>
                <p className="text-sm text-[#10243B]">Terima kasih, {contactForm.name || 'Pengunjung'}. Formulir ini siap dihubungkan ke handler WordPress pada Tahap 3.</p>
                <button type="button" onClick={() => setContactSent(false)} className={`${inlineTouch} text-xs font-semibold text-[#15803D] underline cursor-pointer`}>
                  Kirim pesan lain
                </button>
              </div>
            ) : (
              <form
                onSubmit={(e) => {
                  e.preventDefault();
                  setContactSent(true);
                }}
                className="p-6 lg:p-8 border border-[#D8E2EE] rounded-lg bg-white space-y-4"
              >
                <h2 className="text-lg font-bold text-[#10243B]">Formulir Konsultasi</h2>
                <div className={`grid ${grid2} gap-4`}>
                  <div>
                    <label htmlFor="c-name" className="block text-sm font-medium text-[#10243B] mb-1.5">Nama</label>
                    <input
                      id="c-name"
                      type="text"
                      required
                      value={contactForm.name}
                      onChange={(e) => setContactForm({ ...contactForm, name: e.target.value })}
                      className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                    />
                  </div>
                  <div>
                    <label htmlFor="c-contact" className="block text-sm font-medium text-[#10243B] mb-1.5">Email / WhatsApp</label>
                    <input
                      id="c-contact"
                      type="text"
                      required
                      value={contactForm.contact}
                      onChange={(e) => setContactForm({ ...contactForm, contact: e.target.value })}
                      className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                    />
                  </div>
                </div>
                <div>
                  <label htmlFor="c-topic" className="block text-sm font-medium text-[#10243B] mb-1.5">Topik Konsultasi</label>
                  <select
                    id="c-topic"
                    value={contactForm.topic}
                    onChange={(e) => setContactForm({ ...contactForm, topic: e.target.value })}
                    className={`w-full ${inputTouch} px-3.5 text-sm border border-[#B9C7D9] rounded-md bg-white`}
                  >
                    {SERVICES.map((s) => (
                      <option key={s.id} value={s.title}>{s.title}</option>
                    ))}
                  </select>
                </div>
                <div>
                  <label htmlFor="c-msg" className="block text-sm font-medium text-[#10243B] mb-1.5">Pesan</label>
                  <textarea
                    id="c-msg"
                    rows={4}
                    required
                    value={contactForm.message}
                    onChange={(e) => setContactForm({ ...contactForm, message: e.target.value })}
                    className="w-full p-3.5 text-sm border border-[#B9C7D9] rounded-md"
                  />
                </div>
                <button type="submit" className={`px-6 ${btnTouch} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}>
                  Kirim Pesan Konsultasi
                </button>
              </form>
            )}
          </div>
        </div>

        <div className="max-w-3xl space-y-4">
          <h2 className="text-xl font-bold text-[#10243B]">FAQ Kontak</h2>
          <FaqAccordion items={GENERAL_FAQS} />
        </div>
      </section>
    </div>
  );
}
