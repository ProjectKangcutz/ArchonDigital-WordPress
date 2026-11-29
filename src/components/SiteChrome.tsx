import { useState } from 'react';
import { Menu, X } from 'lucide-react';
import type { PageId } from '../data/stage2Data';

export type ViewportMode = 'desktop' | 'tablet' | 'mobile';

interface SiteHeaderProps {
  activePage: PageId;
  onNavigate: (page: PageId) => void;
  viewport: ViewportMode;
}

const NAV_LINKS: { id: PageId; label: string }[] = [
  { id: 'services', label: 'Services' },
  { id: 'portfolio', label: 'Portfolio' },
  { id: 'pricing', label: 'Pricing' },
  { id: 'articles', label: 'Articles' },
  { id: 'products', label: 'Products' },
];

export function SiteHeader({ activePage, onNavigate, viewport }: SiteHeaderProps) {
  const [drawerOpen, setDrawerOpen] = useState(false);
  const isCompact = viewport !== 'desktop';

  const handleNav = (page: PageId) => {
    onNavigate(page);
    setDrawerOpen(false);
  };

  return (
    <header className="sticky top-0 z-30 bg-white border-b border-[#D8E2EE]">
      <div className={`max-w-[1280px] mx-auto px-4 ${isCompact ? 'h-[60px]' : 'lg:px-8 h-[72px]'} flex items-center justify-between gap-8`}>
        {/* Zone 1: Single-line Brand Wordmark */}
        <button
          type="button"
          onClick={() => handleNav('homepage')}
          className={`inline-flex items-center ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-lg font-extrabold tracking-tight text-[#10243B] whitespace-nowrap shrink-0 cursor-pointer`}
          style={{ fontFamily: 'var(--font-heading)' }}
        >
          ArchonDigital
        </button>

        {/* Zone 2: 5 concise single-line text links (Desktop) */}
        {!isCompact && (
          <nav aria-label="Navigasi Utama" className="hidden lg:flex items-center gap-5">
            {NAV_LINKS.map((item) => {
              const isActive = activePage === item.id;
              return (
                <button
                  key={item.id}
                  type="button"
                  onClick={() => handleNav(item.id)}
                  className={`inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-1 text-sm font-medium whitespace-nowrap shrink-0 border-b-2 transition-colors cursor-pointer ${
                    isActive
                      ? 'text-[#10243B] border-[#29D5E8]'
                      : 'text-[#475569] border-transparent hover:text-[#10243B] hover:border-[#B9C7D9]'
                  }`}
                >
                  {item.label}
                </button>
              );
            })}
          </nav>
        )}

        {/* Zone 3: 1 primary action (+ compact portal link / mobile menu trigger) */}
        <div className="flex items-center gap-3 shrink-0">
          {!isCompact && (
            <button
              type="button"
              onClick={() => handleNav('client-dashboard')}
              className={`hidden lg:inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-1.5 text-sm font-medium whitespace-nowrap shrink-0 transition-colors cursor-pointer ${
                activePage === 'client-dashboard' ? 'text-[#0A7E8C]' : 'text-[#475569] hover:text-[#10243B]'
              }`}
            >
              Portal
            </button>
          )}
          <button
            type="button"
            onClick={() => handleNav('client-brief')}
            className={`px-4 py-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-xs font-semibold bg-[#10243B] text-white rounded-md hover:bg-[#1A3658] transition-colors whitespace-nowrap shrink-0 cursor-pointer`}
            style={{ fontFamily: 'var(--font-heading)' }}
          >
            Mulai Brief
          </button>

          {isCompact && (
            <button
              type="button"
              onClick={() => setDrawerOpen((prev) => !prev)}
              aria-label={drawerOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi'}
              aria-expanded={drawerOpen}
              className={`${viewport === 'mobile' ? 'w-12 h-12' : 'w-11 h-11'} inline-flex items-center justify-center rounded-md border border-[#D8E2EE] text-[#10243B] hover:bg-[#F3F6FA] cursor-pointer`}
            >
              {drawerOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          )}
        </div>
      </div>

      {/* Mobile / Tablet Navigation Drawer */}
      {isCompact && drawerOpen && (
        <nav aria-label="Menu Mobile" className="bg-white border-t border-[#D8E2EE] px-4 py-4 space-y-1">
          {NAV_LINKS.map((item) => (
            <button
              key={item.id}
              type="button"
              onClick={() => handleNav(item.id)}
              className={`w-full text-left px-3 min-h-[48px] rounded-md text-sm font-medium flex items-center justify-between cursor-pointer ${
                activePage === item.id ? 'bg-[#F3F6FA] text-[#10243B] font-semibold' : 'text-[#475569] hover:bg-[#F3F6FA]'
              }`}
            >
              <span>{item.label}</span>
            </button>
          ))}
          <button
            type="button"
            onClick={() => handleNav('contact')}
            className={`w-full text-left px-3 min-h-[48px] rounded-md text-sm font-medium cursor-pointer ${
              activePage === 'contact' ? 'bg-[#F3F6FA] text-[#10243B] font-semibold' : 'text-[#475569] hover:bg-[#F3F6FA]'
            }`}
          >
            Contact
          </button>
          <button
            type="button"
            onClick={() => handleNav('client-dashboard')}
            className={`w-full text-left px-3 min-h-[48px] rounded-md text-sm font-medium cursor-pointer ${
              activePage === 'client-dashboard' ? 'bg-[#F3F6FA] text-[#10243B] font-semibold' : 'text-[#475569] hover:bg-[#F3F6FA]'
            }`}
          >
            Client Portal
          </button>
          <div className="pt-3 border-t border-[#D8E2EE]">
            <button
              type="button"
              onClick={() => handleNav('client-brief')}
              className="w-full min-h-[48px] px-4 py-2.5 text-sm font-semibold bg-[#10243B] text-white rounded-md hover:bg-[#1A3658] cursor-pointer"
            >
              Mulai Client Brief
            </button>
          </div>
        </nav>
      )}
    </header>
  );
}

interface SiteFooterProps {
  onNavigate: (page: PageId) => void;
  viewport: ViewportMode;
}

export function SiteFooter({ onNavigate, viewport }: SiteFooterProps) {
  const colsClass =
    viewport === 'mobile'
      ? 'grid-cols-1 gap-8'
      : viewport === 'tablet'
        ? 'grid-cols-2 gap-8'
        : 'grid-cols-4 gap-10';

  return (
    <footer className="bg-[#0B1726] text-white border-t border-[#1E3552]">
      <div className="max-w-[1280px] mx-auto px-4 lg:px-8 py-14">
        <div className={`grid ${colsClass}`}>
          <div className="space-y-3">
            <div className="text-lg font-extrabold tracking-tight" style={{ fontFamily: 'var(--font-heading)' }}>
              ArchonDigital
            </div>
            <p className="text-sm text-[#CBD5E1] leading-relaxed">
              Penyedia pengembangan website dan solusi teknologi terstruktur untuk bisnis dan UMKM.
            </p>
            <p className="text-xs text-[#94A3B8]">archondigital.web.id</p>
          </div>

          <div className="space-y-3">
            <h4 className="text-sm font-semibold text-white">Layanan</h4>
            <ul className="space-y-1 text-sm text-[#CBD5E1]">
              <li>
                <button type="button" onClick={() => onNavigate('services')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer text-left`}>
                  Website UMKM & Landing Page
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('services')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer text-left`}>
                  Company Profile & E-Commerce
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('services')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer text-left`}>
                  Sistem Web Custom & Otomasi
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('services')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer text-left`}>
                  SEO Teknis & VPS Management
                </button>
              </li>
            </ul>
          </div>

          <div className="space-y-3">
            <h4 className="text-sm font-semibold text-white">Eksplorasi</h4>
            <ul className="space-y-1 text-sm text-[#CBD5E1]">
              <li>
                <button type="button" onClick={() => onNavigate('portfolio')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Portfolio (Demo)
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('pricing')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Estimasi Paket & Harga
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('articles')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Artikel Teknis
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('products')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Produk Digital
                </button>
              </li>
            </ul>
          </div>

          <div className="space-y-3">
            <h4 className="text-sm font-semibold text-white">Klien & Kontak</h4>
            <ul className="space-y-1 text-sm text-[#CBD5E1]">
              <li>
                <button type="button" onClick={() => onNavigate('client-brief')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Isi Client Brief
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('client-dashboard')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Client Portal
                </button>
              </li>
              <li>
                <button type="button" onClick={() => onNavigate('contact')} className={`inline-flex items-center -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} hover:text-[#29D5E8] transition-colors cursor-pointer`}>
                  Hubungi & Konsultasi
                </button>
              </li>
            </ul>
          </div>
        </div>

        <div className="mt-12 pt-6 border-t border-[#1E3552] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs text-[#94A3B8]">
          <span>© 2026 ArchonDigital. Seluruh hak cipta dilindungi.</span>
          <span>Rancangan Design System & UI/UX Tahap 2</span>
        </div>
      </div>
    </footer>
  );
}
