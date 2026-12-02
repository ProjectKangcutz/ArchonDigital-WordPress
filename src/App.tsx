import { useState } from 'react';
import { Monitor, Tablet, Smartphone, Layers, Palette, LayoutGrid } from 'lucide-react';
import type { PageId } from './data/stage2Data';
import { SiteFooter, SiteHeader, type ViewportMode } from './components/SiteChrome';
import { PublicPages } from './components/PublicPages';
import { ClientDashboardView } from './components/ClientDashboardView';
import { DesignSystemView } from './components/DesignSystemView';
import { WireframeFlowsView } from './components/WireframeFlowsView';

type StudioMode = 'hifi' | 'design-system' | 'wireframes';

const PAGE_OPTIONS: { id: PageId; label: string }[] = [
  { id: 'homepage', label: '1. Homepage' },
  { id: 'services', label: '2. Services' },
  { id: 'portfolio', label: '3. Portfolio' },
  { id: 'pricing', label: '4. Pricing' },
  { id: 'articles', label: '5. Articles' },
  { id: 'products', label: '6. Products' },
  { id: 'client-brief', label: '7. Client Brief' },
  { id: 'client-dashboard', label: '8. Client Dashboard' },
  { id: 'contact', label: '9. Contact' },
];

export default function App() {
  const [studioMode, setStudioMode] = useState<StudioMode>('hifi');
  const [viewport, setViewport] = useState<ViewportMode>('desktop');
  const [activePage, setActivePage] = useState<PageId>('client-dashboard');

  const frameWidthClass =
    viewport === 'mobile'
      ? 'max-w-[390px] mx-auto my-6 border border-[#B9C7D9] rounded-xl shadow-lg overflow-hidden'
      : viewport === 'tablet'
        ? 'max-w-[768px] mx-auto my-6 border border-[#B9C7D9] rounded-xl shadow-lg overflow-hidden'
        : 'w-full';

  return (
    <div className="min-h-screen bg-[#E8EEF5] text-[#10243B] flex flex-col">
      {/* Stage 2 Design Studio Controls */}
      <div className="bg-[#0B1726] text-white border-b border-[#1E3552] px-4 py-2.5">
        <div className="max-w-[1440px] mx-auto flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-2">
            <span className="text-xs font-bold tracking-tight text-white" style={{ fontFamily: 'var(--font-heading)' }}>
              ArchonDigital UI/UX Studio
            </span>
            <span className="text-xs text-[#94A3B8]">· Tahap 2 Design System & Prototype</span>
          </div>

          <div className="flex flex-wrap items-center gap-2">
            {/* Mode Switch */}
            <div className="flex items-center gap-1 p-0.5 bg-[#132942] rounded-md border border-[#1E3552]">
              <button
                type="button"
                onClick={() => setStudioMode('hifi')}
                className={`px-2.5 py-1.5 text-xs font-medium rounded inline-flex items-center gap-1.5 cursor-pointer ${
                  studioMode === 'hifi' ? 'bg-[#29D5E8] text-[#0B1726] font-semibold' : 'text-[#CBD5E1] hover:text-white'
                }`}
              >
                <Layers className="w-3.5 h-3.5" />
                <span>High-Fidelity UI</span>
              </button>
              <button
                type="button"
                onClick={() => setStudioMode('design-system')}
                className={`px-2.5 py-1.5 text-xs font-medium rounded inline-flex items-center gap-1.5 cursor-pointer ${
                  studioMode === 'design-system' ? 'bg-[#29D5E8] text-[#0B1726] font-semibold' : 'text-[#CBD5E1] hover:text-white'
                }`}
              >
                <Palette className="w-3.5 h-3.5" />
                <span>Design System</span>
              </button>
              <button
                type="button"
                onClick={() => setStudioMode('wireframes')}
                className={`px-2.5 py-1.5 text-xs font-medium rounded inline-flex items-center gap-1.5 cursor-pointer ${
                  studioMode === 'wireframes' ? 'bg-[#29D5E8] text-[#0B1726] font-semibold' : 'text-[#CBD5E1] hover:text-white'
                }`}
              >
                <LayoutGrid className="w-3.5 h-3.5" />
                <span>Wireframe & Flow</span>
              </button>
            </div>

            {/* Page Selector (visible in Hi-Fi and Wireframes) */}
            {studioMode !== 'design-system' && (
              <select
                aria-label="Pilih Halaman"
                value={activePage}
                onChange={(e) => setActivePage(e.target.value as PageId)}
                className="h-8 px-2.5 text-xs bg-[#132942] text-white border border-[#1E3552] rounded-md cursor-pointer"
              >
                {PAGE_OPTIONS.map((opt) => (
                  <option key={opt.id} value={opt.id}>
                    {opt.label}
                  </option>
                ))}
              </select>
            )}

            {/* Viewport Switcher */}
            <div className="flex items-center gap-1 p-0.5 bg-[#132942] rounded-md border border-[#1E3552]">
              {[
                { id: 'desktop' as const, label: 'Desktop', icon: Monitor },
                { id: 'tablet' as const, label: 'Tablet', icon: Tablet },
                { id: 'mobile' as const, label: 'Mobile', icon: Smartphone },
              ].map((vp) => {
                const Icon = vp.icon;
                return (
                  <button
                    key={vp.id}
                    type="button"
                    onClick={() => setViewport(vp.id)}
                    aria-label={`Pratinjau ${vp.label}`}
                    className={`px-2 py-1.5 text-xs rounded inline-flex items-center gap-1 cursor-pointer ${
                      viewport === vp.id ? 'bg-white text-[#0B1726] font-semibold' : 'text-[#CBD5E1] hover:text-white'
                    }`}
                  >
                    <Icon className="w-3.5 h-3.5" />
                    <span className="hidden sm:inline">{vp.label}</span>
                  </button>
                );
              })}
            </div>
          </div>
        </div>
      </div>

      {/* Rendered Viewport Canvas */}
      <div className="flex-1 overflow-x-clip">
        <div className={`${frameWidthClass} bg-white min-h-[calc(100vh-52px)] flex flex-col`}>
          {studioMode === 'design-system' ? (
            <DesignSystemView />
          ) : studioMode === 'wireframes' ? (
            <WireframeFlowsView activePage={activePage} onSelectPage={setActivePage} viewport={viewport} />
          ) : activePage === 'client-dashboard' ? (
            <ClientDashboardView viewport={viewport} onNavigateSite={(p) => setActivePage(p)} />
          ) : (
            <>
              <SiteHeader activePage={activePage} onNavigate={setActivePage} viewport={viewport} />
              <main className="flex-1">
                <PublicPages page={activePage} viewport={viewport} onNavigate={setActivePage} />
              </main>
              <SiteFooter onNavigate={setActivePage} viewport={viewport} />
            </>
          )}
        </div>
      </div>
    </div>
  );
}
