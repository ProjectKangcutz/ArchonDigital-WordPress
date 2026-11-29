import { useState } from 'react';
import { Check, AlertCircle, Info, ChevronLeft, ChevronRight, X } from 'lucide-react';

const PALETTE_TOKENS = [
  { name: 'Primary Navy', token: '--ad-color-navy', hex: '#10243B', lightText: true, usage: 'Brand, heading, CTA di latar terang' },
  { name: 'Accent Cyan', token: '--ad-color-cyan', hex: '#29D5E8', lightText: false, usage: 'Aksen CTA gelap, focus ring, highlight aktif' },
  { name: 'White', token: '--ad-color-white', hex: '#FFFFFF', lightText: false, usage: 'Canvas utama & teks di atas latar gelap' },
  { name: 'Light Surface', token: '--ad-color-surface-light', hex: '#F3F6FA', lightText: false, usage: 'Seksi selang-seling & latar dashboard' },
  { name: 'Dark Surface', token: '--ad-color-surface-dark', hex: '#0B1726', lightText: true, usage: 'Hero cinematic, CTA penutup, footer' },
  { name: 'Neutral Secondary', token: '--ad-text-secondary', hex: '#475569', lightText: true, usage: 'Body pendukung (rasio 7.5:1 di #FFFFFF)' },
];

const CONTRAST_AUDIT = [
  { pair: '#10243B di atas #FFFFFF', ratio: '14.9 : 1', level: 'WCAG AAA' },
  { pair: '#475569 di atas #FFFFFF', ratio: '7.5 : 1', level: 'WCAG AAA' },
  { pair: '#FFFFFF di atas #0B1726', ratio: '17.8 : 1', level: 'WCAG AAA' },
  { pair: '#0B1726 di atas #29D5E8', ratio: '10.7 : 1', level: 'WCAG AAA' },
  { pair: '#0A7E8C di atas #FFFFFF', ratio: '4.8 : 1', level: 'WCAG AA' },
];

export function DesignSystemView() {
  const [loadingDemo, setLoadingDemo] = useState(false);
  const [inputVal, setInputVal] = useState('');
  const [inputError, setInputError] = useState(false);
  const [modalOpen, setModalOpen] = useState(false);
  const [activePageNum, setActivePageNum] = useState(1);

  return (
    <div className="max-w-[1160px] mx-auto px-4 lg:px-8 py-12 space-y-14">
      <div className="border-b border-[#D8E2EE] pb-8">
        <div className="text-xs font-semibold text-[#0A7E8C] mb-2">Dokumentasi Visual Interaktif · Tahap 2</div>
        <h1 className="text-3xl lg:text-4xl font-extrabold text-[#10243B] tracking-tight mb-3">
          Design System ArchonDigital
        </h1>
        <p className="text-base text-[#475569] max-w-3xl leading-relaxed">
          Spesimen langsung untuk seluruh 18 elemen Design System: warna & token semantik, skala tipografi Manrope/Inter, spacing, radius, tombol, form, navigasi, breadcrumb, pagination, modal, dan audit kontras WCAG AA.
        </p>
      </div>

      {/* 1 & 2: Color Palette & Contrast */}
      <section className="space-y-6">
        <h2 className="text-2xl font-bold text-[#10243B]">01. Color Palette & Audit Kontras</h2>
        <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {PALETTE_TOKENS.map((c) => (
            <div key={c.token} className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white">
              <div
                className={`h-20 p-4 flex items-end justify-between font-mono text-xs font-semibold ${c.lightText ? 'text-white' : 'text-[#0B1726]'}`}
                style={{ backgroundColor: c.hex }}
              >
                <span>{c.hex}</span>
                <span className="opacity-85">{c.token}</span>
              </div>
              <div className="p-4">
                <div className="text-sm font-bold text-[#10243B]">{c.name}</div>
                <p className="text-xs text-[#475569] mt-1">{c.usage}</p>
              </div>
            </div>
          ))}
        </div>

        <div className="border border-[#D8E2EE] rounded-lg overflow-hidden bg-white">
          <table className="w-full text-left text-sm">
            <thead className="bg-[#F3F6FA] border-b border-[#D8E2EE] text-xs text-[#475569]">
              <tr>
                <th className="px-4 py-3 font-semibold">Pasangan Warna</th>
                <th className="px-4 py-3 font-semibold">Rasio Kontras</th>
                <th className="px-4 py-3 font-semibold">Kepatuhan</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-[#D8E2EE]">
              {CONTRAST_AUDIT.map((row) => (
                <tr key={row.pair}>
                  <td className="px-4 py-3 font-mono text-xs text-[#10243B]">{row.pair}</td>
                  <td className="px-4 py-3 tabular-nums font-semibold">{row.ratio}</td>
                  <td className="px-4 py-3 text-xs font-medium text-[#15803D]">{row.level}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      {/* 3: Typography Scale */}
      <section className="space-y-6">
        <h2 className="text-2xl font-bold text-[#10243B]">02. Typography Scale (Manrope & Inter)</h2>
        <div className="border border-[#D8E2EE] rounded-lg bg-white divide-y divide-[#D8E2EE]">
          <div className="p-5 flex flex-col md:flex-row md:items-baseline justify-between gap-2">
            <div className="text-4xl font-extrabold text-[#10243B]" style={{ fontFamily: 'var(--font-heading)' }}>
              Display Hero Headline
            </div>
            <span className="font-mono text-xs text-[#64748B]">Manrope 800 · clamp(2.25rem, 4vw, 3.5rem)</span>
          </div>
          <div className="p-5 flex flex-col md:flex-row md:items-baseline justify-between gap-2">
            <div className="text-2xl font-bold text-[#10243B]" style={{ fontFamily: 'var(--font-heading)' }}>
              Heading H2 — Layanan Pengembangan Web
            </div>
            <span className="font-mono text-xs text-[#64748B]">Manrope 700 · clamp(1.5rem, 2.4vw, 2.125rem)</span>
          </div>
          <div className="p-5 flex flex-col md:flex-row md:items-baseline justify-between gap-2">
            <p className="text-base text-[#475569] max-w-xl">
              Body Default — Inter Regular memastikan keterbacaan artikel teknis dan formulir pada layar desktop maupun mobile dengan line-height 1.65.
            </p>
            <span className="font-mono text-xs text-[#64748B]">Inter 400 · 16px / 1.65</span>
          </div>
        </div>
      </section>

      {/* 4, 5, 6, 7: Spacing, Grid & Radius */}
      <section className="space-y-6">
        <h2 className="text-2xl font-bold text-[#10243B]">03. Spacing, Breakpoints & Radius</h2>
        <div className="grid md:grid-cols-2 gap-6">
          <div className="border border-[#D8E2EE] rounded-lg p-5 bg-white space-y-3">
            <h3 className="text-base font-bold text-[#10243B]">Spacing Scale (Basis 4px)</h3>
            {[4, 8, 16, 24, 32, 48, 64].map((px) => (
              <div key={px} className="flex items-center gap-3 text-xs">
                <span className="w-12 font-mono tabular-nums text-[#64748B]">{px}px</span>
                <div className="h-3 bg-[#10243B] rounded-xs" style={{ width: `${px * 2}px` }} />
              </div>
            ))}
          </div>
          <div className="border border-[#D8E2EE] rounded-lg p-5 bg-white space-y-4">
            <h3 className="text-base font-bold text-[#10243B]">Border Radius & Breakpoints</h3>
            <div className="flex flex-wrap gap-3">
              {[
                { label: '4px sm', cls: 'rounded-sm' },
                { label: '6px md', cls: 'rounded-md' },
                { label: '8px lg', cls: 'rounded-lg' },
                { label: '12px xl', cls: 'rounded-xl' },
              ].map((r) => (
                <div key={r.label} className={`px-4 py-3 border border-[#B9C7D9] bg-[#F3F6FA] text-xs font-mono ${r.cls}`}>
                  {r.label}
                </div>
              ))}
            </div>
            <div className="text-sm text-[#475569] space-y-1 pt-2">
              <div><strong className="text-[#10243B]">Desktop:</strong> Mulai 1024px (acuan 1440px, 12 kolom · target sentuh ≥ 44×44px)</div>
              <div><strong className="text-[#10243B]">Tablet:</strong> 768–1023px (8 kolom)</div>
              <div><strong className="text-[#10243B]">Mobile:</strong> Di bawah 768px (acuan 390px, 4 kolom · target sentuh ≥ 48×48px)</div>
            </div>
          </div>
        </div>
      </section>

      {/* 8 & 17: Button Variants & States */}
      <section className="space-y-6">
        <h2 className="text-2xl font-bold text-[#10243B]">04. Button Variants & Interactive States</h2>
        <div className="border border-[#D8E2EE] rounded-lg p-6 bg-white space-y-6">
          <div className="flex flex-wrap items-center gap-3">
            <button type="button" className="px-5 min-h-[44px] bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] active:translate-y-px cursor-pointer">
              Primary Navy
            </button>
            <button type="button" className="px-5 min-h-[44px] border border-[#B9C7D9] text-[#10243B] text-sm font-semibold rounded-md hover:bg-[#F3F6FA] cursor-pointer">
              Secondary Outline
            </button>
            <button type="button" className="px-5 min-h-[44px] text-[#0A7E8C] text-sm font-semibold rounded-md hover:bg-[#F3F6FA] cursor-pointer">
              Ghost Text
            </button>
            <button type="button" disabled className="px-5 min-h-[44px] bg-[#10243B] text-white text-sm font-semibold rounded-md opacity-45 cursor-not-allowed">
              Disabled State
            </button>
            <button
              type="button"
              onClick={() => {
                setLoadingDemo(true);
                setTimeout(() => setLoadingDemo(false), 1200);
              }}
              aria-busy={loadingDemo}
              className="px-5 min-h-[44px] bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer"
            >
              {loadingDemo ? 'Memproses...' : 'Uji Loading State'}
            </button>
          </div>
          <div className="p-5 rounded-lg bg-[#0B1726] flex flex-wrap items-center gap-3">
            <button type="button" className="px-5 min-h-[44px] bg-[#29D5E8] text-[#0B1726] text-sm font-bold rounded-md hover:bg-[#1EC2D6] cursor-pointer">
              Primary Cyan (Seksi Gelap)
            </button>
            <button type="button" className="px-5 min-h-[44px] border border-[#334E6E] text-white text-sm font-semibold rounded-md hover:bg-[#132942] cursor-pointer">
              Outline Dark
            </button>
          </div>
        </div>
      </section>

      {/* 9, 12, 13, 14, 15: Form, Alerts, Breadcrumb, Pagination, Modal */}
      <section className="space-y-6">
        <h2 className="text-2xl font-bold text-[#10243B]">05. Form, Alert, Breadcrumb, Pagination & Modal</h2>
        <div className="grid md:grid-cols-2 gap-6">
          <div className="border border-[#D8E2EE] rounded-lg p-6 bg-white space-y-4">
            <label htmlFor="ds-input" className="block text-sm font-medium text-[#10243B]">
              Contoh Validasi Input
            </label>
            <input
              id="ds-input"
              type="email"
              value={inputVal}
              onChange={(e) => {
                setInputVal(e.target.value);
                setInputError(false);
              }}
              placeholder="nama@perusahaan.co.id"
              aria-invalid={inputError}
              className={`w-full h-11 px-3.5 text-sm rounded-md border ${inputError ? 'border-[#B91C1C]' : 'border-[#B9C7D9]'}`}
            />
            {inputError && <p className="text-xs text-[#B91C1C]">Mohon masukkan format email yang valid.</p>}
            <div className="flex gap-2">
              <button
                type="button"
                onClick={() => setInputError(!inputVal.includes('@'))}
                className="px-4 min-h-[44px] bg-[#10243B] text-white text-xs font-semibold rounded-md cursor-pointer"
              >
                Validasi Field
              </button>
              <button
                type="button"
                onClick={() => setModalOpen(true)}
                className="px-4 min-h-[44px] border border-[#B9C7D9] text-[#10243B] text-xs font-semibold rounded-md hover:bg-[#F3F6FA] cursor-pointer"
              >
                Buka Contoh Modal
              </button>
            </div>
          </div>

          <div className="border border-[#D8E2EE] rounded-lg p-6 bg-white space-y-4">
            <div className="p-3 rounded-md border border-[#BBF7D0] bg-[#ECFDF5] text-[#15803D] text-xs flex items-center gap-2">
              <Check className="w-4 h-4 shrink-0" />
              <span>Success Alert: Formulir Client Brief berhasil dikirim.</span>
            </div>
            <div className="p-3 rounded-md border border-[#A5F3FC] bg-[#ECFEFF] text-[#0E7490] text-xs flex items-center gap-2">
              <Info className="w-4 h-4 shrink-0" />
              <span>Demo Label: Seluruh showcase ditandai Demo / Concept.</span>
            </div>
            <div className="p-3 rounded-md border border-[#FECACA] bg-[#FEF2F2] text-[#B91C1C] text-xs flex items-center gap-2">
              <AlertCircle className="w-4 h-4 shrink-0" />
              <span>Error Alert: Wajib sertakan ikon & teks eksplisit.</span>
            </div>

            <nav aria-label="Contoh Breadcrumb" className="text-xs text-[#64748B] pt-2">
              <span>Beranda</span> <span className="mx-1.5">/</span>
              <span>Articles</span> <span className="mx-1.5">/</span>
              <span className="text-[#10243B] font-semibold">Judul Artikel</span>
            </nav>

            <div className="flex items-center gap-1.5 pt-1">
              <button type="button" onClick={() => setActivePageNum((p) => Math.max(1, p - 1))} aria-label="Halaman sebelumnya" className="w-11 h-11 border border-[#D8E2EE] rounded-md inline-flex items-center justify-center hover:bg-[#F3F6FA] cursor-pointer">
                <ChevronLeft className="w-4 h-4" />
              </button>
              {[1, 2, 3].map((n) => (
                <button
                  key={n}
                  type="button"
                  onClick={() => setActivePageNum(n)}
                  className={`w-11 h-11 rounded-md text-xs font-semibold tabular-nums cursor-pointer ${
                    activePageNum === n ? 'bg-[#10243B] text-white' : 'border border-[#D8E2EE] text-[#475569] hover:bg-[#F3F6FA]'
                  }`}
                >
                  {n}
                </button>
              ))}
              <button type="button" onClick={() => setActivePageNum((p) => Math.min(3, p + 1))} aria-label="Halaman berikutnya" className="w-11 h-11 border border-[#D8E2EE] rounded-md inline-flex items-center justify-center hover:bg-[#F3F6FA] cursor-pointer">
                <ChevronRight className="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>
      </section>

      {modalOpen && (
        <div className="fixed inset-0 z-50 bg-[#0B1726]/60 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="ds-modal-title">
          <div className="bg-white border border-[#D8E2EE] rounded-xl max-w-md w-full p-6 shadow-xl space-y-4">
            <div className="flex items-center justify-between">
              <h3 id="ds-modal-title" className="text-lg font-bold text-[#10243B]">Contoh Dialog Modal</h3>
              <button type="button" onClick={() => setModalOpen(false)} aria-label="Tutup modal" className="w-11 h-11 rounded-md inline-flex items-center justify-center hover:bg-[#F3F6FA] cursor-pointer">
                <X className="w-4 h-4" />
              </button>
            </div>
            <p className="text-sm text-[#475569] leading-relaxed">
              Modal memakai radius 12px, backdrop gelap transparan, fokus ring cyan, dan tombol aksi yang jelas.
            </p>
            <div className="flex justify-end gap-2 pt-2">
              <button type="button" onClick={() => setModalOpen(false)} className="px-4 min-h-[44px] border border-[#B9C7D9] rounded-md text-xs font-semibold cursor-pointer">
                Tutup
              </button>
              <button type="button" onClick={() => setModalOpen(false)} className="px-4 min-h-[44px] bg-[#10243B] text-white rounded-md text-xs font-semibold cursor-pointer">
                Mengerti
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
