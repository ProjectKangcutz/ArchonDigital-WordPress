import { useState } from 'react';
import {
  LayoutDashboard,
  ShoppingBag,
  FolderKanban,
  Receipt,
  MessageSquare,
  Bell,
  UserCog,
  Menu,
  X,
  ArrowLeft,
  Check,
  Send,
} from 'lucide-react';
import type { PageId } from '../data/stage2Data';
import type { ViewportMode } from './SiteChrome';

type DashboardTab = 'summary' | 'orders' | 'projects' | 'invoices' | 'messages' | 'notifications' | 'profile';

interface ClientDashboardViewProps {
  viewport: ViewportMode;
  onNavigateSite: (page: PageId) => void;
}

const DASHBOARD_MENU: { id: DashboardTab; label: string; icon: typeof LayoutDashboard }[] = [
  { id: 'summary', label: 'Ringkasan Akun', icon: LayoutDashboard },
  { id: 'orders', label: 'Pesanan', icon: ShoppingBag },
  { id: 'projects', label: 'Status Proyek', icon: FolderKanban },
  { id: 'invoices', label: 'Invoice & Pembayaran', icon: Receipt },
  { id: 'messages', label: 'Pesan', icon: MessageSquare },
  { id: 'notifications', label: 'Notifikasi', icon: Bell },
  { id: 'profile', label: 'Profil & Akun', icon: UserCog },
];

const DEMO_ORDERS = [
  { id: 'ORD-DEMO-01', item: 'Company Profile Bisnis (Konsep Demo)', date: '18 Nov 2026', amount: 'Estimasi', status: 'Berjalan' },
  { id: 'ORD-DEMO-02', item: 'Setup VPS & Hardening Awal (Konsep Demo)', date: '12 Nov 2026', amount: 'Estimasi', status: 'Selesai' },
];

const DEMO_INVOICES = [
  { number: 'INV-DEMO-2026-01', desc: 'Tahap 1 — Uang Muka Konsep Demo', due: '25 Nov 2026', total: 'Rp [Contoh Nominal]', status: 'Menunggu Pembayaran' },
  { number: 'INV-DEMO-2026-00', desc: 'Setup Lingkungan Staging Demo', due: '12 Nov 2026', total: 'Rp [Contoh Nominal]', status: 'Lunas' },
];

export function ClientDashboardView({ viewport, onNavigateSite }: ClientDashboardViewProps) {
  const [activeTab, setActiveTab] = useState<DashboardTab>('summary');
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [viewState, setViewState] = useState<'populated' | 'empty' | 'loading'>('populated');
  const [messages, setMessages] = useState([
    { sender: 'Admin ArchonDigital', time: '10:15', text: 'Halo, pratinjau struktur halaman utama telah diperbarui sesuai catatan brief Anda.' },
    { sender: 'Akun Demo Klien', time: '10:28', text: 'Terima kasih, bagian menu layanan di mobile sudah terlihat rapi.' },
  ]);
  const [draftMessage, setDraftMessage] = useState('');
  const [notifications, setNotifications] = useState([
    { id: 'n1', title: 'Status Proyek Diperbarui', detail: 'Milestone Arsitektur & Desain ditandai selesai (Contoh Demo).', time: '2 jam lalu', unread: true },
    { id: 'n2', title: 'Invoice Baru Diterbitkan', detail: 'INV-DEMO-2026-01 tersedia untuk ditinjau.', time: '1 hari lalu', unread: false },
  ]);
  const [profileName, setProfileName] = useState('Contoh Akun Klien (Demo)');
  const [profileBusiness, setProfileBusiness] = useState('Usaha Demo Nusantara');
  const [profileSaved, setProfileSaved] = useState(false);

  const isCompact = viewport !== 'desktop';

  const handleSendMessage = (e: React.FormEvent) => {
    e.preventDefault();
    const trimmed = draftMessage.trim();
    if (!trimmed) return;
    setMessages((prev) => [...prev, { sender: 'Akun Demo Klien', time: 'Baru saja', text: trimmed }]);
    setDraftMessage('');
  };

  const markAllRead = () => {
    setNotifications((prev) => prev.map((n) => ({ ...n, unread: false })));
  };

  const activeLabel = DASHBOARD_MENU.find((m) => m.id === activeTab)?.label ?? 'Ringkasan Akun';

  return (
    <div className="min-h-[680px] bg-[#F3F6FA] text-[#10243B] flex flex-col">
      {/* Workspace Top Bar */}
      <div className="bg-white border-b border-[#D8E2EE] px-4 lg:px-6 h-16 flex items-center justify-between gap-4">
        <div className="flex items-center gap-3 min-w-0">
          {isCompact && (
            <button
              type="button"
              onClick={() => setMobileMenuOpen((v) => !v)}
              aria-label="Menu Portal Klien"
              className={`${viewport === 'mobile' ? 'w-12 h-12' : 'w-11 h-11'} inline-flex items-center justify-center rounded-md border border-[#D8E2EE] text-[#10243B] cursor-pointer shrink-0`}
            >
              {mobileMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          )}
          <div className="min-w-0">
            <div className="text-xs text-[#64748B] truncate">Client Portal / {activeLabel}</div>
            <div className="text-sm font-bold text-[#10243B] truncate">Konsep Workspace Klien (Data Demo)</div>
          </div>
        </div>

        <div className="flex items-center gap-2 shrink-0">
          <div className="hidden sm:flex items-center gap-1 p-1 bg-[#F3F6FA] rounded-md border border-[#D8E2EE]">
            {(['populated', 'empty', 'loading'] as const).map((st) => (
              <button
                key={st}
                type="button"
                onClick={() => setViewState(st)}
                className={`px-3 min-h-[44px] text-xs font-medium rounded cursor-pointer transition-colors ${
                  viewState === st ? 'bg-white text-[#10243B] shadow-xs' : 'text-[#64748B] hover:text-[#10243B]'
                }`}
              >
                {st === 'populated' ? 'Terisi' : st === 'empty' ? 'Kosong' : 'Loading'}
              </button>
            ))}
          </div>

          <button
            type="button"
            onClick={() => onNavigateSite('homepage')}
            className={`inline-flex items-center gap-1.5 px-3 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-xs font-medium text-[#475569] border border-[#D8E2EE] rounded-md hover:bg-[#F3F6FA] whitespace-nowrap cursor-pointer`}
          >
            <ArrowLeft className="w-3.5 h-3.5" />
            <span>Situs Utama</span>
          </button>
        </div>
      </div>

      {/* Mobile Drawer */}
      {isCompact && mobileMenuOpen && (
        <div className="bg-white border-b border-[#D8E2EE] px-4 py-3 space-y-1">
          {DASHBOARD_MENU.map((item) => {
            const Icon = item.icon;
            const active = activeTab === item.id;
            return (
              <button
                key={item.id}
                type="button"
                onClick={() => {
                  setActiveTab(item.id);
                  setMobileMenuOpen(false);
                }}
                className={`w-full flex items-center gap-3 px-3 min-h-[48px] rounded-md text-sm cursor-pointer ${
                  active ? 'bg-[#F3F6FA] text-[#10243B] font-semibold' : 'text-[#475569] hover:bg-[#F3F6FA]'
                }`}
              >
                <Icon className={`w-4 h-4 ${active ? 'text-[#0A7E8C]' : 'text-[#64748B]'}`} />
                <span>{item.label}</span>
              </button>
            );
          })}
        </div>
      )}

      <div className="flex-1 flex">
        {/* Desktop Sidebar */}
        {!isCompact && (
          <aside className="w-[256px] shrink-0 bg-white border-r border-[#D8E2EE] p-4 flex flex-col justify-between">
            <nav aria-label="Menu Dashboard Klien" className="space-y-1">
              {DASHBOARD_MENU.map((item) => {
                const Icon = item.icon;
                const active = activeTab === item.id;
                return (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => setActiveTab(item.id)}
                    className={`w-full flex items-center gap-3 px-3 min-h-[44px] rounded-md text-sm transition-colors cursor-pointer ${
                      active
                        ? 'bg-[#F3F6FA] text-[#10243B] font-semibold'
                        : 'text-[#475569] hover:bg-[#F3F6FA] hover:text-[#10243B]'
                    }`}
                  >
                    <Icon className={`w-4 h-4 shrink-0 ${active ? 'text-[#0A7E8C]' : 'text-[#64748B]'}`} />
                    <span className="truncate">{item.label}</span>
                  </button>
                );
              })}
            </nav>

            <div className="pt-4 border-t border-[#D8E2EE] text-xs text-[#64748B] leading-relaxed">
              Rancangan UI fungsional Tahap 2. Implementasi autentikasi dan database dijadwalkan di Tahap 3+.
            </div>
          </aside>
        )}

        {/* Main Workspace Viewport */}
        <main className="flex-1 p-4 lg:p-6 space-y-6 min-w-0">
          {viewState === 'loading' ? (
            <div className="space-y-4" aria-busy="true">
              <div className={`grid ${viewport === 'mobile' ? 'grid-cols-1' : 'grid-cols-4'} gap-4`}>
                {[1, 2, 3, 4].map((k) => (
                  <div key={k} className="h-24 bg-white border border-[#D8E2EE] rounded-lg p-4 animate-pulse">
                    <div className="h-3 w-24 bg-[#E8EEF5] rounded mb-3" />
                    <div className="h-7 w-12 bg-[#E8EEF5] rounded" />
                  </div>
                ))}
              </div>
              <div className="h-64 bg-white border border-[#D8E2EE] rounded-lg p-6 animate-pulse">
                <div className="h-4 w-48 bg-[#E8EEF5] rounded mb-4" />
                <div className="space-y-3">
                  <div className="h-10 bg-[#F3F6FA] rounded" />
                  <div className="h-10 bg-[#F3F6FA] rounded" />
                </div>
              </div>
            </div>
          ) : viewState === 'empty' ? (
            <div className="bg-white border border-[#D8E2EE] rounded-lg p-8 text-center max-w-xl mx-auto my-8">
              <h2 className="text-lg font-bold text-[#10243B] mb-2">Belum Ada Data pada Bagian Ini</h2>
              <p className="text-sm text-[#475569] mb-6 leading-relaxed">
                Ketika Anda mengajukan proyek baru melalui Client Brief, rincian pesanan, progres milestone, dan invoice akan tampil otomatis di sini.
              </p>
              <button
                type="button"
                onClick={() => onNavigateSite('client-brief')}
                className={`px-5 py-2.5 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}
              >
                Buat Client Brief Baru
              </button>
            </div>
          ) : (
            <>
              {activeTab === 'summary' && (
                <div className="space-y-6">
                  <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white border border-[#D8E2EE] rounded-lg p-5">
                    <div>
                      <span className="text-xs font-medium text-[#0A7E8C]">Pratinjau Konsep Dashboard</span>
                      <h2 className="text-xl font-bold text-[#10243B] mt-0.5">{profileName}</h2>
                      <p className="text-sm text-[#475569]">{profileBusiness} · Contoh workspace operasional klien</p>
                    </div>
                    <button
                      type="button"
                      onClick={() => onNavigateSite('client-brief')}
                      className={`px-4 py-2.5 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} bg-[#10243B] text-white text-xs font-semibold rounded-md hover:bg-[#1A3658] whitespace-nowrap shrink-0 cursor-pointer`}
                    >
                      Ajukan Proyek Baru
                    </button>
                  </div>

                  <div className={`grid ${viewport === 'mobile' ? 'grid-cols-1' : viewport === 'tablet' ? 'grid-cols-2' : 'grid-cols-4'} gap-4`}>
                    {[
                      { label: 'Pesanan Aktif', value: '01' },
                      { label: 'Proyek Berjalan', value: '01' },
                      { label: 'Invoice Menunggu', value: '01' },
                      { label: 'Pesan Belum Dibaca', value: String(notifications.filter((n) => n.unread).length).padStart(2, '0') },
                    ].map((stat) => (
                      <div key={stat.label} className="bg-white border border-[#D8E2EE] rounded-lg p-4">
                        <div className="text-xs text-[#64748B] font-medium">{stat.label}</div>
                        <div className="text-2xl font-bold text-[#10243B] mt-1 tabular-nums">{stat.value}</div>
                      </div>
                    ))}
                  </div>

                  <div className={`grid ${viewport === 'desktop' ? 'grid-cols-12' : 'grid-cols-1'} gap-6`}>
                    <div className={`${viewport === 'desktop' ? 'col-span-7' : ''} bg-white border border-[#D8E2EE] rounded-lg p-5`}>
                      <div className="flex items-center justify-between mb-4">
                        <h3 className="text-base font-bold text-[#10243B]">Status Proyek Aktif</h3>
                        <button
                          type="button"
                          onClick={() => setActiveTab('projects')}
                          className={`inline-flex items-center px-1 -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-xs font-semibold text-[#0A7E8C] hover:underline cursor-pointer`}
                        >
                          Lihat Detail
                        </button>
                      </div>
                      <div className="space-y-3">
                        <div className="flex items-center justify-between text-sm">
                          <span className="font-semibold text-[#10243B]">Website Company Profile (Demo)</span>
                          <span className="text-xs font-medium px-2 py-0.5 rounded border border-[#A5F3FC] bg-[#ECFEFF] text-[#0E7490]">
                            Pengembangan
                          </span>
                        </div>
                        <div className="grid grid-cols-4 gap-2 pt-2">
                          {['Brief', 'Desain', 'Pengembangan', 'Serah Terima'].map((step, idx) => (
                            <div key={step} className="space-y-1.5">
                              <div className={`h-1.5 rounded-sm ${idx <= 2 ? 'bg-[#29D5E8]' : 'bg-[#E8EEF5]'}`} />
                              <div className="text-[11px] text-[#475569]">{step}</div>
                            </div>
                          ))}
                        </div>
                      </div>
                    </div>

                    <div className={`${viewport === 'desktop' ? 'col-span-5' : ''} bg-white border border-[#D8E2EE] rounded-lg p-5`}>
                      <div className="flex items-center justify-between mb-4">
                        <h3 className="text-base font-bold text-[#10243B]">Tagihan Terdekat</h3>
                        <button
                          type="button"
                          onClick={() => setActiveTab('invoices')}
                          className={`inline-flex items-center px-1 -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-xs font-semibold text-[#0A7E8C] hover:underline cursor-pointer`}
                        >
                          Semua Invoice
                        </button>
                      </div>
                      <div className="space-y-2 text-sm">
                        <div className="font-semibold text-[#10243B] tabular-nums">INV-DEMO-2026-01</div>
                        <div className="text-[#475569]">Jatuh tempo: 25 Nov 2026</div>
                        <div className="pt-2 flex items-center justify-between">
                          <span className="text-xs font-medium px-2 py-0.5 rounded border border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]">
                            Menunggu Pembayaran
                          </span>
                          <button
                            type="button"
                            onClick={() => setActiveTab('invoices')}
                            className={`inline-flex items-center px-1 -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-xs font-semibold text-[#10243B] underline cursor-pointer`}
                          >
                            Rincian
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              )}

              {activeTab === 'orders' && (
                <div className="bg-white border border-[#D8E2EE] rounded-lg overflow-hidden">
                  <div className="px-5 py-4 border-b border-[#D8E2EE]">
                    <h2 className="text-base font-bold text-[#10243B]">Daftar Pesanan (Contoh Demo)</h2>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                      <thead className="bg-[#F3F6FA] text-xs text-[#475569] border-b border-[#D8E2EE]">
                        <tr>
                          <th className="px-5 py-3 font-semibold">ID Pesanan</th>
                          <th className="px-5 py-3 font-semibold">Layanan / Produk</th>
                          <th className="px-5 py-3 font-semibold">Tanggal</th>
                          <th className="px-5 py-3 font-semibold">Status</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-[#D8E2EE]">
                        {DEMO_ORDERS.map((ord) => (
                          <tr key={ord.id} className="hover:bg-[#F3F6FA]/60">
                            <td className="px-5 py-3 font-mono text-xs tabular-nums">{ord.id}</td>
                            <td className="px-5 py-3 font-medium text-[#10243B]">{ord.item}</td>
                            <td className="px-5 py-3 text-[#475569] tabular-nums">{ord.date}</td>
                            <td className="px-5 py-3">
                              <span
                                className={`inline-block text-xs font-medium px-2 py-0.5 rounded border ${
                                  ord.status === 'Selesai'
                                    ? 'border-[#BBF7D0] bg-[#ECFDF5] text-[#15803D]'
                                    : 'border-[#A5F3FC] bg-[#ECFEFF] text-[#0E7490]'
                                }`}
                              >
                                {ord.status}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>
              )}

              {activeTab === 'projects' && (
                <div className="bg-white border border-[#D8E2EE] rounded-lg p-5 space-y-5">
                  <div>
                    <h2 className="text-base font-bold text-[#10243B]">Linimasa Proyek — Website Company Profile (Demo)</h2>
                    <p className="text-xs text-[#64748B] mt-1">Tahapan pengerjaan terstruktur dari Client Brief hingga serah terima.</p>
                  </div>
                  <div className="space-y-3">
                    {[
                      { stage: '01. Client Brief & Ruang Lingkup', date: '10 Nov 2026', done: true },
                      { stage: '02. Design System & Wireframe', date: '15 Nov 2026', done: true },
                      { stage: '03. Implementasi Block Theme', date: 'Sedang Berjalan', done: false },
                      { stage: '04. Pengujian & Peluncuran', date: 'Menunggu Tahap 3', done: false },
                    ].map((ms) => (
                      <div key={ms.stage} className="flex items-center justify-between p-3.5 rounded-md border border-[#D8E2EE] bg-[#F3F6FA]/50">
                        <div className="flex items-center gap-3">
                          <div className={`w-6 h-6 rounded flex items-center justify-center text-xs font-bold ${ms.done ? 'bg-[#10243B] text-[#29D5E8]' : 'bg-white border border-[#B9C7D9] text-[#64748B]'}`}>
                            {ms.done ? <Check className="w-3.5 h-3.5" /> : '•'}
                          </div>
                          <span className="text-sm font-medium text-[#10243B]">{ms.stage}</span>
                        </div>
                        <span className="text-xs text-[#64748B] tabular-nums">{ms.date}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {activeTab === 'invoices' && (
                <div className="bg-white border border-[#D8E2EE] rounded-lg overflow-hidden">
                  <div className="px-5 py-4 border-b border-[#D8E2EE] flex items-center justify-between">
                    <h2 className="text-base font-bold text-[#10243B]">Invoice & Pembayaran (Contoh Demo)</h2>
                    <span className="text-xs text-[#64748B]">Integrasi gateway aktif di tahap berikutnya</span>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                      <thead className="bg-[#F3F6FA] text-xs text-[#475569] border-b border-[#D8E2EE]">
                        <tr>
                          <th className="px-5 py-3 font-semibold">Nomor Invoice</th>
                          <th className="px-5 py-3 font-semibold">Keterangan</th>
                          <th className="px-5 py-3 font-semibold">Jatuh Tempo</th>
                          <th className="px-5 py-3 font-semibold text-right">Nominal</th>
                          <th className="px-5 py-3 font-semibold">Status</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-[#D8E2EE]">
                        {DEMO_INVOICES.map((inv) => (
                          <tr key={inv.number} className="hover:bg-[#F3F6FA]/60">
                            <td className="px-5 py-3 font-mono text-xs tabular-nums">{inv.number}</td>
                            <td className="px-5 py-3 text-[#10243B]">{inv.desc}</td>
                            <td className="px-5 py-3 text-[#475569] tabular-nums">{inv.due}</td>
                            <td className="px-5 py-3 text-right font-medium tabular-nums">{inv.total}</td>
                            <td className="px-5 py-3">
                              <span
                                className={`inline-block text-xs font-medium px-2 py-0.5 rounded border ${
                                  inv.status === 'Lunas'
                                    ? 'border-[#BBF7D0] bg-[#ECFDF5] text-[#15803D]'
                                    : 'border-[#FDE68A] bg-[#FFFBEB] text-[#B45309]'
                                }`}
                              >
                                {inv.status}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>
              )}

              {activeTab === 'messages' && (
                <div className="bg-white border border-[#D8E2EE] rounded-lg flex flex-col h-[460px]">
                  <div className="px-5 py-4 border-b border-[#D8E2EE]">
                    <h2 className="text-base font-bold text-[#10243B]">Komunikasi Proyek dengan Admin</h2>
                  </div>
                  <div className="flex-1 p-5 space-y-4 overflow-y-auto bg-[#F3F6FA]/40">
                    {messages.map((m, idx) => (
                      <div key={idx} className={`max-w-lg p-3.5 rounded-lg border text-sm ${m.sender.includes('Admin') ? 'bg-white border-[#D8E2EE]' : 'bg-[#10243B] text-white border-[#10243B] ml-auto'}`}>
                        <div className={`text-xs mb-1 ${m.sender.includes('Admin') ? 'text-[#64748B]' : 'text-[#CBD5E1]'}`}>
                          {m.sender} · {m.time}
                        </div>
                        <p className="leading-relaxed">{m.text}</p>
                      </div>
                    ))}
                  </div>
                  <form onSubmit={handleSendMessage} className="p-3 border-t border-[#D8E2EE] flex gap-2">
                    <input
                      type="text"
                      value={draftMessage}
                      onChange={(e) => setDraftMessage(e.target.value)}
                      placeholder="Tulis pesan untuk tim ArchonDigital..."
                      aria-label="Tulis pesan"
                      className={`flex-1 ${viewport === 'mobile' ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#B9C7D9] rounded-md bg-white text-[#10243B]`}
                    />
                    <button
                      type="submit"
                      className={`px-4 ${viewport === 'mobile' ? 'h-12' : 'h-11'} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] inline-flex items-center gap-2 cursor-pointer`}
                    >
                      <Send className="w-4 h-4" />
                      <span>Kirim</span>
                    </button>
                  </form>
                </div>
              )}

              {activeTab === 'notifications' && (
                <div className="bg-white border border-[#D8E2EE] rounded-lg p-5 space-y-4">
                  <div className="flex items-center justify-between">
                    <h2 className="text-base font-bold text-[#10243B]">Notifikasi Akun</h2>
                    <button
                      type="button"
                      onClick={markAllRead}
                      className={`inline-flex items-center px-1 -my-2 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} text-xs font-semibold text-[#0A7E8C] hover:underline cursor-pointer`}
                    >
                      Tandai semua dibaca
                    </button>
                  </div>
                  <div className="divide-y divide-[#D8E2EE]">
                    {notifications.map((n) => (
                      <div key={n.id} className="py-3.5 flex items-start justify-between gap-4">
                        <div>
                          <div className="text-sm font-semibold text-[#10243B]">
                            {n.title}{' '}
                            {n.unread && <span className="ml-2 text-xs font-medium text-[#0A7E8C]">(Baru)</span>}
                          </div>
                          <p className="text-sm text-[#475569] mt-0.5">{n.detail}</p>
                        </div>
                        <span className="text-xs text-[#64748B] whitespace-nowrap">{n.time}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}

              {activeTab === 'profile' && (
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    setProfileSaved(true);
                    setTimeout(() => setProfileSaved(false), 2500);
                  }}
                  className="bg-white border border-[#D8E2EE] rounded-lg p-6 max-w-xl space-y-4"
                >
                  <h2 className="text-base font-bold text-[#10243B]">Profil & Pengaturan Akun</h2>
                  <div>
                    <label htmlFor="dash-name" className="block text-sm font-medium text-[#10243B] mb-1.5">
                      Nama Lengkap
                    </label>
                    <input
                      id="dash-name"
                      type="text"
                      value={profileName}
                      onChange={(e) => setProfileName(e.target.value)}
                      className={`w-full ${viewport === 'mobile' ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                    />
                  </div>
                  <div>
                    <label htmlFor="dash-biz" className="block text-sm font-medium text-[#10243B] mb-1.5">
                      Nama Bisnis / UMKM
                    </label>
                    <input
                      id="dash-biz"
                      type="text"
                      value={profileBusiness}
                      onChange={(e) => setProfileBusiness(e.target.value)}
                      className={`w-full ${viewport === 'mobile' ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#B9C7D9] rounded-md`}
                    />
                  </div>
                  <div className="pt-2 flex items-center gap-3">
                    <button
                      type="submit"
                      className={`px-5 ${viewport === 'mobile' ? 'min-h-[48px]' : 'min-h-[44px]'} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1A3658] cursor-pointer`}
                    >
                      Simpan Perubahan
                    </button>
                    {profileSaved && <span className="text-sm font-medium text-[#15803D]">Perubahan pratinjau disimpan.</span>}
                  </div>
                </form>
              )}
            </>
          )}
        </main>
      </div>
    </div>
  );
}
