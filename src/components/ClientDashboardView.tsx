import { useState } from 'react';
import {
  LayoutDashboard,
  ShoppingBag,
  Layers,
  FileText,
  MessageSquare,
  Download,
  UserCog,
  LogOut,
  Bell,
  Menu,
  X,
  ArrowLeft,
  ArrowRight,
  Plus,
  Check,
  CheckCircle2,
  Clock,
  CreditCard,
  Send,
  ExternalLink,
} from 'lucide-react';
import type { PageId } from '../data/stage2Data';
import type { ViewportMode } from './SiteChrome';

type DashboardTab =
  | 'summary'
  | 'orders'
  | 'projects'
  | 'briefs'
  | 'messages'
  | 'downloads'
  | 'profile';

interface ClientDashboardViewProps {
  viewport: ViewportMode;
  onNavigateSite: (page: PageId) => void;
}

interface OrderRecord {
  id: string;
  date: string;
  service: string;
  paymentMethod: string;
  total: string;
  status: 'Menunggu Pembayaran' | 'Diproses' | 'Selesai';
}

interface ProjectRecord {
  id: string;
  code: string;
  name: string;
  status: 'Sedang Dikerjakan' | 'Review' | 'Persiapan';
  progress: number;
  updatedAt: string;
  summary: string;
}

interface BriefRecord {
  id: string;
  title: string;
  submittedAt: string;
  packageName: string;
  status: 'Menunggu Review' | 'Disetujui' | 'Selesai';
}

interface ActivityRecord {
  id: string;
  type: 'project' | 'payment' | 'order' | 'message';
  category: string;
  title: string;
  time: string;
  unread?: boolean;
  targetTab: DashboardTab;
}

interface DownloadRecord {
  id: string;
  name: string;
  orderRef: string;
  format: string;
  updatedAt: string;
}

const DEMO_ORDERS: OrderRecord[] = [
  {
    id: '#AD-2048',
    date: '01 Des 2026',
    service: 'Website Company Profile Pro',
    paymentMethod: 'Midtrans Virtual Account',
    total: 'Rp 4.500.000',
    status: 'Menunggu Pembayaran',
  },
  {
    id: '#AD-2041',
    date: '24 Nov 2026',
    service: 'Sistem Katalog UMKM + SEO',
    paymentMethod: 'BCA Virtual Account',
    total: 'Rp 3.200.000',
    status: 'Diproses',
  },
  {
    id: '#AD-2035',
    date: '12 Nov 2026',
    service: 'Paket Maintenance & SSL Tahunan',
    paymentMethod: 'QRIS Midtrans',
    total: 'Rp 850.000',
    status: 'Selesai',
  },
  {
    id: '#AD-2019',
    date: '02 Okt 2026',
    service: 'Landing Page Kampanye Produk',
    paymentMethod: 'Transfer Bank',
    total: 'Rp 2.400.000',
    status: 'Selesai',
  },
];

const DEMO_PROJECTS: ProjectRecord[] = [
  {
    id: 'prj-1',
    code: 'PRJ-2026-08',
    name: 'Company Profile PT Nusantara',
    status: 'Sedang Dikerjakan',
    progress: 72,
    updatedAt: '02 Des 2026',
    summary: 'Integrasi halaman layanan, performa mobile, dan struktur blok tema selesai.',
  },
  {
    id: 'prj-2',
    code: 'PRJ-2026-06',
    name: 'Sistem Katalog UMKM',
    status: 'Review',
    progress: 90,
    updatedAt: '01 Des 2026',
    summary: 'Menunggu persetujuan akhir daftar produk dan teks halaman kontak.',
  },
  {
    id: 'prj-3',
    code: 'PRJ-2026-09',
    name: 'Redesign Landing Page Q1',
    status: 'Persiapan',
    progress: 25,
    updatedAt: '29 Nov 2026',
    summary: 'Penyusunan wireframe hero, kalkulator paket, dan aset visual awal.',
  },
];

const DEMO_BRIEFS: BriefRecord[] = [
  {
    id: 'BRF-104',
    title: 'Redesign Landing Page Produk Q1',
    submittedAt: '28 Nov 2026',
    packageName: 'Landing Page Konversi',
    status: 'Menunggu Review',
  },
  {
    id: 'BRF-098',
    title: 'Integrasi Payment Gateway Midtrans',
    submittedAt: '19 Nov 2026',
    packageName: 'Custom WooCommerce Module',
    status: 'Disetujui',
  },
  {
    id: 'BRF-087',
    title: 'Website Company Profile PT Nusantara',
    submittedAt: '04 Nov 2026',
    packageName: 'Company Profile Pro',
    status: 'Selesai',
  },
];

const DEMO_ACTIVITIES: ActivityRecord[] = [
  {
    id: 'act-1',
    type: 'project',
    category: 'Progress Proyek',
    title: 'Milestone Desain & Blok Layanan pada Company Profile PT Nusantara mencapai 72%.',
    time: '2 jam lalu',
    unread: true,
    targetTab: 'projects',
  },
  {
    id: 'act-2',
    type: 'order',
    category: 'Pesanan Baru',
    title: 'Pesanan #AD-2048 menunggu penyelesaian pembayaran via Midtrans Virtual Account.',
    time: 'Kemarin',
    unread: true,
    targetTab: 'orders',
  },
  {
    id: 'act-3',
    type: 'payment',
    category: 'Pembayaran Terverifikasi',
    title: 'Pembayaran untuk pesanan #AD-2041 sebesar Rp 3.200.000 telah dikonfirmasi.',
    time: '24 Nov 2026',
    unread: false,
    targetTab: 'orders',
  },
  {
    id: 'act-4',
    type: 'message',
    category: 'Brief Diterima',
    title: 'Client Brief Redesign Landing Page Produk Q1 sedang ditinjau oleh tim ArchonDigital.',
    time: '28 Nov 2026',
    unread: false,
    targetTab: 'briefs',
  },
];

const DEMO_DOWNLOADS: DownloadRecord[] = [
  {
    id: 'dl-1',
    name: 'Panduan Pengelolaan Konten WordPress (PDF)',
    orderRef: '#AD-2035',
    format: 'PDF · 2.4 MB',
    updatedAt: '14 Nov 2026',
  },
  {
    id: 'dl-2',
    name: 'Paket Brand Assets & Favicon Export',
    orderRef: '#AD-2019',
    format: 'ZIP · 8.1 MB',
    updatedAt: '05 Okt 2026',
  },
];

function getInitials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean);
  if (parts.length === 0) return 'AD';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

function getOrderBadgeStyle(status: OrderRecord['status']): string {
  if (status === 'Selesai') {
    return 'bg-[#DCFCE7] text-[#14532D] border-[#BBF7D0]';
  }
  if (status === 'Diproses') {
    return 'bg-[#CEF8FF] text-[#00363C] border-[#A5F3FC]';
  }
  return 'bg-[#FFEEDD] text-[#452B00] border-[#FDE68A]';
}

function getProjectBadgeStyle(status: ProjectRecord['status']): string {
  if (status === 'Review') {
    return 'bg-[#FFEEDD] text-[#452B00] border-[#FDE68A]';
  }
  if (status === 'Sedang Dikerjakan') {
    return 'bg-[#CEF8FF] text-[#00363C] border-[#A5F3FC]';
  }
  return 'bg-[#EAF1FF] text-[#071C33] border-[#CBD5E1]';
}

function getBriefBadgeStyle(status: BriefRecord['status']): string {
  if (status === 'Selesai' || status === 'Disetujui') {
    return 'bg-[#DCFCE7] text-[#14532D] border-[#BBF7D0]';
  }
  return 'bg-[#FFEEDD] text-[#452B00] border-[#FDE68A]';
}

export function ClientDashboardView({ viewport, onNavigateSite }: ClientDashboardViewProps) {
  const [activeTab, setActiveTab] = useState<DashboardTab>('summary');
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
  const [viewState, setViewState] = useState<'populated' | 'empty' | 'loading'>('populated');
  const [commFilter, setCommFilter] = useState<'all' | 'messages' | 'notifications'>('all');

  const [messages, setMessages] = useState([
    {
      id: 'msg-1',
      sender: 'Nadia Kusuma (Project Manager)',
      initials: 'NK',
      time: '10:24 WIB',
      text: 'Halo Pak Raka, struktur halaman layanan dan komponen mobile menu sudah siap untuk ditinjau pada preview.',
      unread: true,
      fromTeam: true,
    },
    {
      id: 'msg-2',
      sender: 'Tim Billing ArchonDigital',
      initials: 'AD',
      time: 'Kemarin',
      text: 'Tagihan untuk pesanan #AD-2048 telah diterbitkan. Anda dapat menyelesaikan pembayaran langsung dari tab Pesanan & Pembayaran.',
      unread: true,
      fromTeam: true,
    },
    {
      id: 'msg-3',
      sender: 'Raka Pratama',
      initials: 'RP',
      time: '29 Nov 2026',
      text: 'Baik, aset logo terbaru dan daftar layanan inti sudah kami kirimkan di lampiran brief.',
      unread: false,
      fromTeam: false,
    },
  ]);

  const [notifications, setNotifications] = useState([
    {
      id: 'n1',
      title: 'Progress Proyek Diperbarui',
      detail: 'Proyek Company Profile PT Nusantara kini berada pada progres 72%.',
      time: '2 jam lalu',
      unread: true,
    },
    {
      id: 'n2',
      title: 'Menunggu Pembayaran #AD-2048',
      detail: 'Silakan selesaikan pembayaran sebesar Rp 4.500.000 melalui Virtual Account Midtrans.',
      time: 'Kemarin',
      unread: true,
    },
    {
      id: 'n3',
      title: 'Pembayaran #AD-2041 Dikonfirmasi',
      detail: 'Pembayaran Sistem Katalog UMKM telah terverifikasi dan proyek masuk tahap pengerjaan.',
      time: '24 Nov 2026',
      unread: false,
    },
  ]);

  const [draftMessage, setDraftMessage] = useState('');
  const [profileName, setProfileName] = useState('Raka Pratama');
  const [profileBusiness, setProfileBusiness] = useState('PT Nusantara Kencana');
  const [profileEmail, setProfileEmail] = useState('raka@nusantarakencana.co.id');
  const [profileSaved, setProfileSaved] = useState(false);

  const isDesktop = viewport === 'desktop';
  const isMobile = viewport === 'mobile';
  const unreadMessagesCount = messages.filter((m) => m.unread).length;
  const unreadNotificationsCount = notifications.filter((n) => n.unread).length;
  const totalUnreadCount = unreadMessagesCount;
  const completedProjectsCount = 3;
  const userInitials = getInitials(profileName);
  const latestOrder = DEMO_ORDERS[0];

  const menuSections: {
    groupLabel: string;
    items: { id: DashboardTab; label: string; icon: typeof LayoutDashboard; badge?: number }[];
  }[] = [
    {
      groupLabel: 'Menu Utama',
      items: [
        { id: 'summary', label: 'Ringkasan', icon: LayoutDashboard },
        { id: 'orders', label: 'Pesanan & Pembayaran', icon: ShoppingBag },
        { id: 'projects', label: 'Proyek & Progress', icon: Layers },
        { id: 'briefs', label: 'Client Brief', icon: FileText },
      ],
    },
    {
      groupLabel: 'Komunikasi & Aset',
      items: [
        {
          id: 'messages',
          label: 'Pesan & Notifikasi',
          icon: MessageSquare,
          badge: totalUnreadCount > 0 ? totalUnreadCount : undefined,
        },
        { id: 'downloads', label: 'Download', icon: Download },
      ],
    },
    {
      groupLabel: 'Akun',
      items: [{ id: 'profile', label: 'Profil & Pengaturan Akun', icon: UserCog }],
    },
  ];

  const flatMenuItems = menuSections.flatMap((section) => section.items);
  const activeTabLabel = flatMenuItems.find((item) => item.id === activeTab)?.label ?? 'Ringkasan';

  const handleSelectTab = (tab: DashboardTab) => {
    setActiveTab(tab);
    setMobileMenuOpen(false);
  };

  const handleSendMessage = (e: React.FormEvent) => {
    e.preventDefault();
    const trimmed = draftMessage.trim();
    if (!trimmed) return;
    setMessages((prev) => [
      {
        id: `msg-${Date.now()}`,
        sender: profileName,
        initials: userInitials,
        time: 'Baru saja',
        text: trimmed,
        unread: false,
        fromTeam: false,
      },
      ...prev,
    ]);
    setDraftMessage('');
  };

  const handleMarkAllRead = () => {
    setMessages((prev) => prev.map((m) => ({ ...m, unread: false })));
    setNotifications((prev) => prev.map((n) => ({ ...n, unread: false })));
  };

  const renderSidebarLogo = () => (
    <button
      type="button"
      onClick={() => onNavigateSite('homepage')}
      className="h-16 px-6 flex items-center gap-3 border-b border-[#E5EAF0] w-full text-left hover:bg-[#F5F7FA] transition-colors cursor-pointer"
    >
      <svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <rect width="28" height="28" rx="7" fill="#10243B" />
        <path d="M14 6L21 20H17.6L16.2 17H11.8L10.4 20H7L14 6ZM14 10.6L12.7 14H15.3L14 10.6Z" fill="#FFFFFF" />
        <rect x="11" y="21.5" width="6" height="2" rx="1" fill="#29D5E8" />
      </svg>
      <span>
        <span className="block text-sm font-bold text-[#10243B] leading-none" style={{ fontFamily: 'var(--font-heading)' }}>
          ArchonDigital
        </span>
        <span className="block text-xs text-[#516071] mt-1 font-medium">Client Portal</span>
      </span>
    </button>
  );

  const renderSidebarNavContent = (mobileDrawer = false) => (
    <div className="flex-1 flex flex-col justify-between">
      <nav aria-label="Navigasi Portal Pelanggan" className="p-4 space-y-5">
        {menuSections.map((section) => (
          <div key={section.groupLabel}>
            <p className="px-3 mb-2 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#64748B]">
              {section.groupLabel}
            </p>
            <ul className="space-y-1">
              {section.items.map((item) => {
                const Icon = item.icon;
                const isActive = activeTab === item.id;
                return (
                  <li key={item.id}>
                    <button
                      type="button"
                      onClick={() => handleSelectTab(item.id)}
                      aria-current={isActive ? 'page' : undefined}
                      className={`relative w-full flex items-center justify-between gap-2.5 px-3 ${
                        mobileDrawer ? 'min-h-[48px]' : 'min-h-[44px]'
                      } rounded-md text-sm transition-colors cursor-pointer ${
                        isActive
                          ? 'bg-[#EAF1FF] text-[#10243B] font-semibold'
                          : 'text-[#516071] hover:text-[#10243B] hover:bg-[#F5F7FA]'
                      }`}
                    >
                      {isActive && (
                        <span
                          className="w-1 h-5 rounded-full bg-[#29D5E8] absolute left-0 top-1/2 -translate-y-1/2"
                          aria-hidden="true"
                        />
                      )}
                      <span className="flex items-center gap-3 min-w-0">
                        <Icon className={`w-[18px] h-[18px] shrink-0 ${isActive ? 'text-[#10243B]' : 'text-[#64748B]'}`} />
                        <span className="truncate">{item.label}</span>
                      </span>
                      {item.badge !== undefined && (
                        <span className="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-[#10243B] text-white text-xs font-semibold tabular-nums shrink-0">
                          {item.badge}
                        </span>
                      )}
                    </button>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>

      {/* Customer Identity + Separated Logout */}
      <div className="p-4 border-t border-[#E5EAF0] space-y-3">
        <div className="flex items-center gap-3 px-2 py-1">
          <div
            className="w-9 h-9 rounded-full bg-[#10243B] text-white flex items-center justify-center text-xs font-bold shrink-0"
            style={{ fontFamily: 'var(--font-heading)' }}
          >
            {userInitials}
          </div>
          <div className="min-w-0">
            <p className="text-sm font-semibold text-[#10243B] truncate">{profileName}</p>
            <p className="text-xs text-[#516071] truncate">{profileBusiness}</p>
          </div>
        </div>

        <div className="pt-2 border-t border-[#E5EAF0]">
          <button
            type="button"
            onClick={() => onNavigateSite('homepage')}
            className={`w-full flex items-center gap-3 px-3 ${
              mobileDrawer ? 'min-h-[48px]' : 'min-h-[44px]'
            } rounded-md text-sm font-medium text-[#AC3231] hover:bg-[#FFEDEB] transition-colors cursor-pointer`}
          >
            <LogOut className="w-[18px] h-[18px] shrink-0" />
            <span>Keluar</span>
          </button>
        </div>
      </div>
    </div>
  );

  return (
    <div className="min-h-[760px] bg-[#F5F7FA] text-[#172B40] flex">
      {/* Desktop Sticky Sidebar (260px) */}
      {isDesktop && (
        <aside className="w-[260px] shrink-0 bg-white border-r border-[#E5EAF0] flex flex-col sticky top-0 self-start min-h-[calc(100vh-52px)]">
          {renderSidebarLogo()}
          {renderSidebarNavContent(false)}
        </aside>
      )}

      {/* Main Content Shell */}
      <div className="flex-1 min-w-0 flex flex-col">
        {/* Compact Top Bar */}
        <header className="h-16 bg-white border-b border-[#E5EAF0] px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 sticky top-0 z-10">
          <div className="flex items-center gap-3 min-w-0">
            {!isDesktop && (
              <button
                type="button"
                onClick={() => setMobileMenuOpen((prev) => !prev)}
                aria-label={mobileMenuOpen ? 'Tutup menu portal' : 'Buka menu portal'}
                aria-expanded={mobileMenuOpen}
                className={`${isMobile ? 'w-12 h-12' : 'w-11 h-11'} inline-flex items-center justify-center rounded-md border border-[#E5EAF0] bg-white text-[#10243B] hover:bg-[#F5F7FA] shrink-0 cursor-pointer`}
              >
                {mobileMenuOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
              </button>
            )}

            <nav aria-label="Breadcrumb" className="flex items-center gap-2 text-xs sm:text-sm min-w-0">
              <span className="text-[#516071] truncate hidden sm:inline">Portal Pelanggan</span>
              <span className="text-[#CBD5E1] hidden sm:inline" aria-hidden="true">
                /
              </span>
              <span className="font-semibold text-[#10243B] truncate" style={{ fontFamily: 'var(--font-heading)' }}>
                {activeTabLabel}
              </span>
            </nav>
          </div>

          <div className="flex items-center gap-2 sm:gap-3 shrink-0">
            {/* Demo State Preview Switcher */}
            {!isMobile && (
              <div className="flex items-center gap-1 p-0.5 bg-[#F5F7FA] rounded-md border border-[#E5EAF0]">
                {(['populated', 'empty', 'loading'] as const).map((state) => (
                  <button
                    key={state}
                    type="button"
                    onClick={() => setViewState(state)}
                    className={`px-2.5 min-h-[36px] text-xs font-medium rounded cursor-pointer transition-colors ${
                      viewState === state ? 'bg-white text-[#10243B] shadow-2xs font-semibold' : 'text-[#516071] hover:text-[#10243B]'
                    }`}
                  >
                    {state === 'populated' ? 'Terisi' : state === 'empty' ? 'Kosong' : 'Loading'}
                  </button>
                ))}
              </div>
            )}

            <button
              type="button"
              onClick={() => {
                setCommFilter('notifications');
                handleSelectTab('messages');
              }}
              aria-label={`Notifikasi (${unreadNotificationsCount} belum dibaca)`}
              className="relative inline-flex items-center justify-center w-10 h-10 rounded-md bg-white text-[#516071] border border-[#E5EAF0] hover:text-[#10243B] hover:bg-[#F5F7FA] cursor-pointer"
            >
              <Bell className="w-[18px] h-[18px]" />
              {(unreadNotificationsCount > 0 || unreadMessagesCount > 0) && (
                <span className="w-2 h-2 rounded-full bg-[#29D5E8] absolute top-2 right-2" aria-hidden="true" />
              )}
            </button>

            <button
              type="button"
              onClick={() => handleSelectTab('profile')}
              className="hidden sm:inline-flex items-center gap-2.5 pl-1 pr-2.5 py-1 rounded-md hover:bg-[#F5F7FA] transition-colors cursor-pointer"
            >
              <span
                className="w-8 h-8 rounded-full bg-[#EAF1FF] text-[#071C33] flex items-center justify-center text-xs font-bold shrink-0"
                style={{ fontFamily: 'var(--font-heading)' }}
              >
                {userInitials}
              </span>
              <span className="text-xs text-[#172B40] font-medium hidden xl:inline">{profileEmail}</span>
            </button>

            <button
              type="button"
              onClick={() => onNavigateSite('homepage')}
              className={`inline-flex items-center gap-1.5 px-3 ${
                isMobile ? 'min-h-[44px]' : 'min-h-[40px]'
              } text-xs font-medium text-[#516071] border border-[#E5EAF0] rounded-md bg-white hover:bg-[#F5F7FA] hover:text-[#10243B] whitespace-nowrap cursor-pointer`}
            >
              <ArrowLeft className="w-3.5 h-3.5" />
              <span>Situs Utama</span>
            </button>
          </div>
        </header>

        {/* Compact Tablet / Mobile Navigation Drawer */}
        {!isDesktop && mobileMenuOpen && (
          <div className="bg-white border-b border-[#E5EAF0] shadow-sm">
            {renderSidebarNavContent(true)}
          </div>
        )}

        {/* Workspace Canvas */}
        <main className="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1440px] w-full mx-auto space-y-6">
          {viewState === 'loading' ? (
            <div className="space-y-6" aria-busy="true">
              <div className="h-28 bg-white border border-[#E5EAF0] rounded-xl p-6 animate-pulse">
                <div className="h-6 w-40 bg-[#EFF0F8] rounded mb-3" />
                <div className="h-4 w-72 bg-[#EFF0F8] rounded" />
              </div>
              <div className={`grid ${isMobile ? 'grid-cols-1' : viewport === 'tablet' ? 'grid-cols-2' : 'grid-cols-4'} gap-5`}>
                {[1, 2, 3, 4].map((idx) => (
                  <div key={idx} className="h-32 bg-white border border-[#E5EAF0] rounded-xl p-5 animate-pulse">
                    <div className="h-3.5 w-24 bg-[#EFF0F8] rounded mb-4" />
                    <div className="h-8 w-14 bg-[#EFF0F8] rounded" />
                  </div>
                ))}
              </div>
              <div className="h-72 bg-white border border-[#E5EAF0] rounded-xl p-6 animate-pulse">
                <div className="h-4 w-44 bg-[#EFF0F8] rounded mb-5" />
                <div className="space-y-3">
                  <div className="h-12 bg-[#F5F7FA] rounded" />
                  <div className="h-12 bg-[#F5F7FA] rounded" />
                  <div className="h-12 bg-[#F5F7FA] rounded" />
                </div>
              </div>
            </div>
          ) : viewState === 'empty' ? (
            <div className="bg-white border border-[#E5EAF0] rounded-xl p-8 sm:p-10 text-center max-w-xl mx-auto my-8">
              <h2 className="text-lg font-bold text-[#10243B] mb-2">Belum Ada Data pada Bagian Ini</h2>
              <p className="text-sm text-[#516071] mb-6 leading-relaxed">
                Saat Anda mengajukan Client Brief atau menyelesaikan pemesanan layanan, ringkasan pesanan, progres proyek, dan pesan akan tampil otomatis di sini.
              </p>
              <button
                type="button"
                onClick={() => onNavigateSite('client-brief')}
                className={`inline-flex items-center gap-2 px-5 py-2.5 ${
                  isMobile ? 'min-h-[48px]' : 'min-h-[44px]'
                } bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1E3149] cursor-pointer`}
              >
                <Plus className="w-4 h-4" />
                <span>Ajukan Brief Baru</span>
              </button>
            </div>
          ) : (
            <>
              {/* OVERVIEW / RINGKASAN TAB */}
              {activeTab === 'summary' && (
                <div className="space-y-7">
                  {/* Page Header & Quick Actions */}
                  <section className="bg-white border border-[#E5EAF0] rounded-xl p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                    <div className="flex items-start sm:items-center gap-4">
                      <div
                        className="w-12 h-12 rounded-full bg-[#10243B] text-white flex items-center justify-center text-base font-bold shrink-0"
                        style={{ fontFamily: 'var(--font-heading)' }}
                      >
                        {userInitials}
                      </div>
                      <div className="min-w-0">
                        <p className="text-xs font-medium text-[#516071]">
                          {profileName} · {profileBusiness} (Contoh Data Demo)
                        </p>
                        <h1 className="text-2xl sm:text-[28px] font-bold text-[#10243B] tracking-tight leading-tight mt-0.5">
                          Ringkasan
                        </h1>
                        <p className="text-sm text-[#516071] mt-1">
                          Selamat datang kembali. Pantau pesanan, progres proyek website, dan pesan terbaru Anda dalam satu tempat.
                        </p>
                      </div>
                    </div>

                    <div className="flex flex-wrap items-center gap-3 shrink-0">
                      <button
                        type="button"
                        onClick={() => handleSelectTab('orders')}
                        className={`inline-flex items-center justify-center px-4 py-2.5 ${
                          isMobile ? 'min-h-[48px]' : 'min-h-[44px]'
                        } rounded-md bg-white text-[#10243B] border border-[#CBD5E1] text-sm font-semibold hover:bg-[#F5F7FA] transition-colors cursor-pointer`}
                      >
                        Lihat Pesanan
                      </button>
                      <button
                        type="button"
                        onClick={() => onNavigateSite('client-brief')}
                        className={`inline-flex items-center justify-center gap-2 px-4 py-2.5 ${
                          isMobile ? 'min-h-[48px]' : 'min-h-[44px]'
                        } rounded-md bg-[#10243B] text-white text-sm font-semibold hover:bg-[#1E3149] transition-colors cursor-pointer`}
                      >
                        <Plus className="w-4 h-4" />
                        <span>Ajukan Brief Baru</span>
                      </button>
                    </div>
                  </section>

                  {/* 4 Compact KPI Cards */}
                  <section
                    aria-label="Ringkasan Metrik"
                    className={`grid ${
                      isMobile ? 'grid-cols-1' : viewport === 'tablet' ? 'grid-cols-2' : 'grid-cols-4'
                    } gap-5`}
                  >
                    {[
                      {
                        label: 'Total Pesanan',
                        value: DEMO_ORDERS.length,
                        hint: '1 menunggu pembayaran',
                        actionLabel: 'Lihat',
                        targetTab: 'orders' as DashboardTab,
                        icon: ShoppingBag,
                        iconBg: 'bg-[#EAF1FF] text-[#071C33]',
                      },
                      {
                        label: 'Proyek Aktif',
                        value: DEMO_PROJECTS.length,
                        hint: '1 dalam tahap review',
                        actionLabel: 'Pantau',
                        targetTab: 'projects' as DashboardTab,
                        icon: Layers,
                        iconBg: 'bg-[#CEF8FF] text-[#00363C]',
                      },
                      {
                        label: 'Pesan Belum Dibaca',
                        value: unreadMessagesCount,
                        hint: 'Dari tim Project Manager',
                        actionLabel: 'Buka',
                        targetTab: 'messages' as DashboardTab,
                        icon: MessageSquare,
                        iconBg: 'bg-[#EAF1FF] text-[#071C33]',
                      },
                      {
                        label: 'Proyek Selesai',
                        value: completedProjectsCount,
                        hint: 'Siap & telah diserahterimakan',
                        actionLabel: 'Detail',
                        targetTab: 'projects' as DashboardTab,
                        icon: CheckCircle2,
                        iconBg: 'bg-[#DCFCE7] text-[#14532D]',
                      },
                    ].map((kpi) => {
                      const Icon = kpi.icon;
                      return (
                        <article
                          key={kpi.label}
                          className="bg-white border border-[#E5EAF0] rounded-xl p-5 flex flex-col justify-between gap-4"
                        >
                          <div className="flex items-center justify-between gap-3">
                            <span className="text-xs font-semibold text-[#516071]">{kpi.label}</span>
                            <span className={`w-9 h-9 rounded-md inline-flex items-center justify-center ${kpi.iconBg}`}>
                              <Icon className="w-[18px] h-[18px]" />
                            </span>
                          </div>
                          <div>
                            <p
                              className="text-[28px] leading-9 font-bold text-[#10243B] tabular-nums"
                              style={{ fontFamily: 'var(--font-heading)' }}
                            >
                              {kpi.value}
                            </p>
                            <div className="flex items-center justify-between gap-2 mt-1.5">
                              <span className="text-xs text-[#516071] truncate">{kpi.hint}</span>
                              <button
                                type="button"
                                onClick={() => handleSelectTab(kpi.targetTab)}
                                className="text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline shrink-0 cursor-pointer"
                              >
                                {kpi.actionLabel}
                              </button>
                            </div>
                          </div>
                        </article>
                      );
                    })}
                  </section>

                  {/* 2-Column Main Grid */}
                  <div className={`grid ${isDesktop ? 'grid-cols-12' : 'grid-cols-1'} gap-7 items-start`}>
                    {/* Left Column (7 cols): Recent Orders + Active Projects */}
                    <div className={`${isDesktop ? 'col-span-7' : ''} space-y-7`}>
                      {/* Recent Order Highlight + Compact Orders Table */}
                      <section className="bg-white border border-[#E5EAF0] rounded-xl overflow-hidden">
                        <div className="px-6 py-4 border-b border-[#E5EAF0] flex items-center justify-between gap-3">
                          <h2 className="text-lg font-semibold text-[#10243B]">Pesanan Terbaru</h2>
                          <button
                            type="button"
                            onClick={() => handleSelectTab('orders')}
                            className="text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                          >
                            Semua Pesanan
                          </button>
                        </div>

                        {/* Latest Order Prominent Strip */}
                        <div className="px-6 py-4 bg-[#F5F7FA] border-b border-[#E5EAF0] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                          <div className="space-y-1 min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                              <span className="text-sm font-bold text-[#10243B] tabular-nums">{latestOrder.id}</span>
                              <span className="text-xs text-[#516071] tabular-nums">{latestOrder.date}</span>
                              <span
                                className={`inline-flex items-center px-2 py-0.5 rounded border text-xs font-semibold ${getOrderBadgeStyle(
                                  latestOrder.status
                                )}`}
                              >
                                {latestOrder.status}
                              </span>
                            </div>
                            <p className="text-sm font-medium text-[#172B40] truncate">{latestOrder.service}</p>
                            <p className="text-xs text-[#516071]">
                              Total tagihan: <strong className="text-[#10243B] tabular-nums">{latestOrder.total}</strong>
                            </p>
                          </div>

                          <button
                            type="button"
                            onClick={() => handleSelectTab('orders')}
                            className={`inline-flex items-center justify-center gap-1.5 px-4 py-2 ${
                              isMobile ? 'min-h-[48px]' : 'min-h-[40px]'
                            } rounded-md bg-[#10243B] text-white text-xs font-semibold hover:bg-[#1E3149] whitespace-nowrap shrink-0 cursor-pointer`}
                          >
                            <span>Lihat Pesanan</span>
                            <ArrowRight className="w-3.5 h-3.5" />
                          </button>
                        </div>

                        {/* Recent 3 Orders Table */}
                        <div className="overflow-x-auto">
                          <table className="w-full text-left border-collapse text-sm">
                            <thead className="bg-white border-b border-[#E5EAF0]">
                              <tr className="text-xs text-[#516071]">
                                <th scope="col" className="py-3 px-5 font-semibold">
                                  Order
                                </th>
                                <th scope="col" className="py-3 px-4 font-semibold">
                                  Tanggal
                                </th>
                                <th scope="col" className="py-3 px-4 font-semibold">
                                  Layanan
                                </th>
                                <th scope="col" className="py-3 px-4 font-semibold">
                                  Total
                                </th>
                                <th scope="col" className="py-3 px-4 font-semibold">
                                  Status
                                </th>
                                <th scope="col" className="py-3 px-5 text-right font-semibold">
                                  Aksi
                                </th>
                              </tr>
                            </thead>
                            <tbody className="divide-y divide-[#E5EAF0]">
                              {DEMO_ORDERS.slice(0, 3).map((ord) => (
                                <tr key={ord.id} className="hover:bg-[#F5F7FA] transition-colors">
                                  <td className="py-3.5 px-5 font-semibold text-[#10243B] tabular-nums whitespace-nowrap">
                                    {ord.id}
                                  </td>
                                  <td className="py-3.5 px-4 text-xs text-[#516071] tabular-nums whitespace-nowrap">
                                    {ord.date}
                                  </td>
                                  <td className="py-3.5 px-4 text-[#172B40] font-medium">{ord.service}</td>
                                  <td className="py-3.5 px-4 font-semibold text-[#10243B] tabular-nums whitespace-nowrap">
                                    {ord.total}
                                  </td>
                                  <td className="py-3.5 px-4">
                                    <span
                                      className={`inline-block text-xs font-semibold px-2 py-0.5 rounded border whitespace-nowrap ${getOrderBadgeStyle(
                                        ord.status
                                      )}`}
                                    >
                                      {ord.status}
                                    </span>
                                  </td>
                                  <td className="py-3.5 px-5 text-right whitespace-nowrap">
                                    <button
                                      type="button"
                                      onClick={() => handleSelectTab('orders')}
                                      className="text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                                    >
                                      Lihat Pesanan
                                    </button>
                                  </td>
                                </tr>
                              ))}
                            </tbody>
                          </table>
                        </div>
                      </section>

                      {/* Active Projects (up to 3 cards) */}
                      <section className="space-y-4">
                        <div className="flex items-center justify-between gap-3">
                          <h2 className="text-lg font-semibold text-[#10243B]">Proyek Aktif</h2>
                          <button
                            type="button"
                            onClick={() => handleSelectTab('projects')}
                            className="text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                          >
                            Lihat Semua Proyek
                          </button>
                        </div>

                        <div className={`grid ${isMobile ? 'grid-cols-1' : 'grid-cols-2'} gap-5 items-stretch`}>
                          {DEMO_PROJECTS.slice(0, 3).map((proj, index) => (
                            <article
                              key={proj.id}
                              className={`bg-white border border-[#E5EAF0] rounded-xl p-5 flex flex-col justify-between gap-4 ${
                                !isMobile && index === 2 ? 'col-span-2' : ''
                              }`}
                            >
                              <div className="space-y-3">
                                <div className="flex items-center justify-between gap-2">
                                  <span
                                    className={`inline-block text-xs font-semibold px-2.5 py-0.5 rounded border ${getProjectBadgeStyle(
                                      proj.status
                                    )}`}
                                  >
                                    {proj.status}
                                  </span>
                                  <span className="text-xs font-mono text-[#64748B] tabular-nums">{proj.code}</span>
                                </div>

                                <h3 className="text-sm font-bold text-[#10243B] leading-snug">{proj.name}</h3>

                                <div>
                                  <div className="flex items-center justify-between text-xs mb-1.5">
                                    <span className="text-[#516071]">Progress Pengerjaan</span>
                                    <span className="font-bold text-[#10243B] tabular-nums">{proj.progress}%</span>
                                  </div>
                                  <div className="w-full h-2 rounded-full bg-[#EFF0F8] overflow-hidden">
                                    <div
                                      className={`h-full rounded-full ${
                                        proj.progress >= 85 ? 'bg-[#10243B]' : 'bg-[#29D5E8]'
                                      }`}
                                      style={{ width: `${proj.progress}%` }}
                                    />
                                  </div>
                                </div>

                                <p className="text-xs text-[#516071] leading-relaxed">{proj.summary}</p>
                              </div>

                              <div className="pt-3 border-t border-[#E5EAF0] flex items-center justify-between gap-3">
                                <span className="text-xs text-[#64748B] tabular-nums">Update: {proj.updatedAt}</span>
                                <button
                                  type="button"
                                  onClick={() => handleSelectTab('projects')}
                                  className="inline-flex items-center gap-1 text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                                >
                                  <span>Lihat Proyek</span>
                                  <ArrowRight className="w-3.5 h-3.5" />
                                </button>
                              </div>
                            </article>
                          ))}
                        </div>
                      </section>
                    </div>

                    {/* Right Column (5 cols): Recent Activity + Recent Messages */}
                    <div className={`${isDesktop ? 'col-span-5' : ''} space-y-6`}>
                      {/* Recent Activity */}
                      <section className="bg-white border border-[#E5EAF0] rounded-xl overflow-hidden">
                        <div className="px-5 py-4 border-b border-[#E5EAF0] flex items-center justify-between gap-2">
                          <h2 className="text-base font-semibold text-[#10243B]">Aktivitas Terbaru</h2>
                          <button
                            type="button"
                            onClick={() => {
                              setCommFilter('notifications');
                              handleSelectTab('messages');
                            }}
                            className="text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                          >
                            Semua Aktivitas
                          </button>
                        </div>

                        <ul className="divide-y divide-[#E5EAF0]">
                          {DEMO_ACTIVITIES.map((act) => (
                            <li key={act.id}>
                              <button
                                type="button"
                                onClick={() => handleSelectTab(act.targetTab)}
                                className={`w-full text-left px-5 py-4 flex items-start gap-3 transition-colors hover:bg-[#F5F7FA] cursor-pointer ${
                                  act.unread ? 'bg-[#EAF1FF]/35' : ''
                                }`}
                              >
                                <span
                                  className={`w-8 h-8 rounded-md inline-flex items-center justify-center shrink-0 mt-0.5 ${
                                    act.type === 'payment'
                                      ? 'bg-[#DCFCE7] text-[#14532D]'
                                      : act.type === 'project'
                                        ? 'bg-[#CEF8FF] text-[#00363C]'
                                        : 'bg-[#EAF1FF] text-[#071C33]'
                                  }`}
                                >
                                  {act.type === 'payment' ? (
                                    <CheckCircle2 className="w-4 h-4" />
                                  ) : act.type === 'order' ? (
                                    <CreditCard className="w-4 h-4" />
                                  ) : (
                                    <Clock className="w-4 h-4" />
                                  )}
                                </span>
                                <div className="flex-1 min-w-0">
                                  <div className="flex items-center justify-between gap-2">
                                    <span className="text-xs font-semibold text-[#10243B]">{act.category}</span>
                                    <span className="text-xs text-[#64748B] tabular-nums shrink-0">{act.time}</span>
                                  </div>
                                  <p className="text-xs text-[#516071] mt-1 leading-relaxed">{act.title}</p>
                                </div>
                              </button>
                            </li>
                          ))}
                        </ul>
                      </section>

                      {/* Recent Messages */}
                      <section className="bg-white border border-[#E5EAF0] rounded-xl overflow-hidden">
                        <div className="px-5 py-4 border-b border-[#E5EAF0] flex items-center justify-between gap-2">
                          <h2 className="text-base font-semibold text-[#10243B]">Pesan Terbaru</h2>
                          <button
                            type="button"
                            onClick={() => {
                              setCommFilter('messages');
                              handleSelectTab('messages');
                            }}
                            className="text-xs font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                          >
                            Lihat Semua Pesan
                          </button>
                        </div>

                        <ul className="divide-y divide-[#E5EAF0]">
                          {messages.slice(0, 3).map((msg) => (
                            <li key={msg.id}>
                              <button
                                type="button"
                                onClick={() => {
                                  setCommFilter('messages');
                                  handleSelectTab('messages');
                                }}
                                className="w-full text-left px-5 py-4 flex items-start gap-3 hover:bg-[#F5F7FA] transition-colors cursor-pointer"
                              >
                                <div
                                  className={`w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold shrink-0 ${
                                    msg.fromTeam
                                      ? 'bg-[#EAF1FF] text-[#071C33]'
                                      : 'bg-[#F5F7FA] border border-[#E5EAF0] text-[#10243B]'
                                  }`}
                                  style={{ fontFamily: 'var(--font-heading)' }}
                                >
                                  {msg.initials}
                                </div>
                                <div className="flex-1 min-w-0">
                                  <div className="flex items-center justify-between gap-2">
                                    <span className="text-sm font-semibold text-[#10243B] truncate">{msg.sender}</span>
                                    <span className="text-xs text-[#64748B] tabular-nums shrink-0">{msg.time}</span>
                                  </div>
                                  <p className="text-xs text-[#516071] truncate mt-1">{msg.text}</p>
                                </div>
                                {msg.unread && (
                                  <span className="text-[11px] font-semibold px-2 py-0.5 rounded bg-[#CEF8FF] text-[#00363C] shrink-0">
                                    Baru
                                  </span>
                                )}
                              </button>
                            </li>
                          ))}
                        </ul>
                      </section>
                    </div>
                  </div>
                </div>
              )}

              {/* ORDERS TAB */}
              {activeTab === 'orders' && (
                <section className="bg-white border border-[#E5EAF0] rounded-xl overflow-hidden">
                  <div className="px-6 py-4 border-b border-[#E5EAF0] flex flex-wrap items-center justify-between gap-3">
                    <div>
                      <h1 className="text-lg font-bold text-[#10243B]">Pesanan & Pembayaran</h1>
                      <p className="text-xs text-[#516071] mt-0.5">Riwayat transaksi WooCommerce & verifikasi Midtrans (Contoh Data Demo).</p>
                    </div>
                    <button
                      type="button"
                      onClick={() => onNavigateSite('products')}
                      className="inline-flex items-center gap-1.5 px-3.5 min-h-[40px] rounded-md border border-[#CBD5E1] text-xs font-semibold text-[#10243B] hover:bg-[#F5F7FA] cursor-pointer"
                    >
                      <span>Lihat Katalog Paket</span>
                      <ExternalLink className="w-3.5 h-3.5" />
                    </button>
                  </div>
                  <div className="overflow-x-auto">
                    <table className="w-full text-left border-collapse text-sm">
                      <thead className="bg-[#F5F7FA] border-b border-[#E5EAF0] text-xs text-[#516071]">
                        <tr>
                          <th className="py-3 px-6 font-semibold">No. Pesanan</th>
                          <th className="py-3 px-4 font-semibold">Tanggal</th>
                          <th className="py-3 px-4 font-semibold">Layanan / Produk</th>
                          <th className="py-3 px-4 font-semibold">Metode</th>
                          <th className="py-3 px-4 font-semibold">Total</th>
                          <th className="py-3 px-6 font-semibold">Status</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-[#E5EAF0]">
                        {DEMO_ORDERS.map((ord) => (
                          <tr key={ord.id} className="hover:bg-[#F5F7FA]">
                            <td className="py-3.5 px-6 font-semibold text-[#10243B] tabular-nums">{ord.id}</td>
                            <td className="py-3.5 px-4 text-xs text-[#516071] tabular-nums">{ord.date}</td>
                            <td className="py-3.5 px-4 font-medium text-[#172B40]">{ord.service}</td>
                            <td className="py-3.5 px-4 text-xs text-[#516071]">{ord.paymentMethod}</td>
                            <td className="py-3.5 px-4 font-semibold text-[#10243B] tabular-nums">{ord.total}</td>
                            <td className="py-3.5 px-6">
                              <span
                                className={`inline-block text-xs font-semibold px-2.5 py-0.5 rounded border ${getOrderBadgeStyle(
                                  ord.status
                                )}`}
                              >
                                {ord.status}
                              </span>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </section>
              )}

              {/* PROJECTS TAB */}
              {activeTab === 'projects' && (
                <section className="space-y-5">
                  <div className="bg-white border border-[#E5EAF0] rounded-xl p-6">
                    <h1 className="text-lg font-bold text-[#10243B]">Proyek & Progress</h1>
                    <p className="text-xs text-[#516071] mt-1">
                      Pantau tahapan pengerjaan website dari Client Brief hingga serah terima akhir.
                    </p>
                  </div>

                  <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {DEMO_PROJECTS.map((proj) => (
                      <article key={proj.id} className="bg-white border border-[#E5EAF0] rounded-xl p-6 space-y-4">
                        <div className="flex items-center justify-between gap-2">
                          <span className="text-xs font-mono text-[#64748B] tabular-nums">{proj.code}</span>
                          <span
                            className={`inline-block text-xs font-semibold px-2.5 py-0.5 rounded border ${getProjectBadgeStyle(
                              proj.status
                            )}`}
                          >
                            {proj.status}
                          </span>
                        </div>
                        <h2 className="text-base font-bold text-[#10243B]">{proj.name}</h2>
                        <div>
                          <div className="flex items-center justify-between text-xs mb-1.5">
                            <span className="text-[#516071]">Progress Pengerjaan</span>
                            <span className="font-bold text-[#10243B] tabular-nums">{proj.progress}%</span>
                          </div>
                          <div className="w-full h-2 rounded-full bg-[#EFF0F8] overflow-hidden">
                            <div
                              className={`h-full rounded-full ${proj.progress >= 85 ? 'bg-[#10243B]' : 'bg-[#29D5E8]'}`}
                              style={{ width: `${proj.progress}%` }}
                            />
                          </div>
                        </div>
                        <p className="text-sm text-[#516071] leading-relaxed">{proj.summary}</p>
                        <div className="pt-3 border-t border-[#E5EAF0] flex items-center justify-between text-xs text-[#64748B]">
                          <span className="tabular-nums">Diperbarui {proj.updatedAt}</span>
                          <button
                            type="button"
                            onClick={() => handleSelectTab('messages')}
                            className="font-semibold text-[#10243B] hover:text-[#0A7E8C] hover:underline cursor-pointer"
                          >
                            Diskusi Proyek
                          </button>
                        </div>
                      </article>
                    ))}
                  </div>
                </section>
              )}

              {/* BRIEFS TAB */}
              {activeTab === 'briefs' && (
                <section className="bg-white border border-[#E5EAF0] rounded-xl overflow-hidden">
                  <div className="px-6 py-4 border-b border-[#E5EAF0] flex flex-wrap items-center justify-between gap-3">
                    <div>
                      <h1 className="text-lg font-bold text-[#10243B]">Client Brief</h1>
                      <p className="text-xs text-[#516071] mt-0.5">Daftar brief proyek yang pernah Anda kirimkan.</p>
                    </div>
                    <button
                      type="button"
                      onClick={() => onNavigateSite('client-brief')}
                      className="inline-flex items-center gap-1.5 px-4 min-h-[40px] rounded-md bg-[#10243B] text-white text-xs font-semibold hover:bg-[#1E3149] cursor-pointer"
                    >
                      <Plus className="w-3.5 h-3.5" />
                      <span>Ajukan Brief Baru</span>
                    </button>
                  </div>
                  <ul className="divide-y divide-[#E5EAF0]">
                    {DEMO_BRIEFS.map((brf) => (
                      <li key={brf.id} className="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-[#F5F7FA]">
                        <div>
                          <div className="flex items-center gap-2 text-xs text-[#64748B] tabular-nums">
                            <span className="font-mono font-semibold text-[#10243B]">{brf.id}</span>
                            <span>·</span>
                            <span>Dikirim {brf.submittedAt}</span>
                          </div>
                          <p className="text-sm font-semibold text-[#10243B] mt-1">{brf.title}</p>
                          <p className="text-xs text-[#516071] mt-0.5">{brf.packageName}</p>
                        </div>
                        <span
                          className={`inline-block self-start sm:self-center text-xs font-semibold px-2.5 py-1 rounded border ${getBriefBadgeStyle(
                            brf.status
                          )}`}
                        >
                          {brf.status}
                        </span>
                      </li>
                    ))}
                  </ul>
                </section>
              )}

              {/* MESSAGES & NOTIFICATIONS TAB */}
              {activeTab === 'messages' && (
                <div className="space-y-6">
                  <div className="bg-white border border-[#E5EAF0] rounded-xl px-6 py-4 flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-2">
                      {(
                        [
                          { id: 'all', label: 'Semua' },
                          { id: 'messages', label: `Pesan (${messages.length})` },
                          { id: 'notifications', label: `Notifikasi (${notifications.length})` },
                        ] as const
                      ).map((opt) => (
                        <button
                          key={opt.id}
                          type="button"
                          onClick={() => setCommFilter(opt.id)}
                          className={`px-3 min-h-[38px] rounded-md text-xs font-semibold transition-colors cursor-pointer ${
                            commFilter === opt.id
                              ? 'bg-[#EAF1FF] text-[#10243B]'
                              : 'text-[#516071] hover:bg-[#F5F7FA] hover:text-[#10243B]'
                          }`}
                        >
                          {opt.label}
                        </button>
                      ))}
                    </div>

                    <button
                      type="button"
                      onClick={handleMarkAllRead}
                      className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0A7E8C] hover:underline cursor-pointer"
                    >
                      <Check className="w-3.5 h-3.5" />
                      <span>Tandai semua dibaca</span>
                    </button>
                  </div>

                  <div className={`grid ${isDesktop && commFilter === 'all' ? 'grid-cols-12' : 'grid-cols-1'} gap-6 items-start`}>
                    {(commFilter === 'all' || commFilter === 'messages') && (
                      <section
                        className={`${
                          isDesktop && commFilter === 'all' ? 'col-span-7' : ''
                        } bg-white border border-[#E5EAF0] rounded-xl flex flex-col overflow-hidden`}
                      >
                        <div className="px-6 py-4 border-b border-[#E5EAF0]">
                          <h1 className="text-base font-bold text-[#10243B]">Pesan dengan Tim ArchonDigital</h1>
                        </div>
                        <div className="p-5 space-y-3 bg-[#F5F7FA] max-h-[360px] overflow-y-auto">
                          {messages.map((m) => (
                            <div
                              key={m.id}
                              className={`max-w-lg p-3.5 rounded-lg border text-sm ${
                                m.fromTeam
                                  ? 'bg-white border-[#E5EAF0] text-[#172B40]'
                                  : 'bg-[#10243B] text-white border-[#10243B] ml-auto'
                              }`}
                            >
                              <div className={`text-xs mb-1 flex items-center justify-between gap-2 ${m.fromTeam ? 'text-[#516071]' : 'text-[#CBD5E1]'}`}>
                                <span className="font-semibold">{m.sender}</span>
                                <span className="tabular-nums">{m.time}</span>
                              </div>
                              <p className="leading-relaxed">{m.text}</p>
                            </div>
                          ))}
                        </div>
                        <form onSubmit={handleSendMessage} className="p-3.5 border-t border-[#E5EAF0] flex gap-2 bg-white">
                          <input
                            type="text"
                            value={draftMessage}
                            onChange={(e) => setDraftMessage(e.target.value)}
                            placeholder="Tulis pesan untuk Project Manager..."
                            aria-label="Tulis pesan"
                            className={`flex-1 ${isMobile ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#CBD5E1] rounded-md bg-white text-[#172B40]`}
                          />
                          <button
                            type="submit"
                            className={`px-4 ${isMobile ? 'h-12' : 'h-11'} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1E3149] inline-flex items-center gap-2 cursor-pointer`}
                          >
                            <Send className="w-4 h-4" />
                            <span>Kirim</span>
                          </button>
                        </form>
                      </section>
                    )}

                    {(commFilter === 'all' || commFilter === 'notifications') && (
                      <section
                        className={`${
                          isDesktop && commFilter === 'all' ? 'col-span-5' : ''
                        } bg-white border border-[#E5EAF0] rounded-xl overflow-hidden`}
                      >
                        <div className="px-6 py-4 border-b border-[#E5EAF0]">
                          <h2 className="text-base font-bold text-[#10243B]">Notifikasi Sistem</h2>
                        </div>
                        <ul className="divide-y divide-[#E5EAF0]">
                          {notifications.map((n) => (
                            <li key={n.id} className={`px-6 py-4 ${n.unread ? 'bg-[#EAF1FF]/35' : ''}`}>
                              <div className="flex items-center justify-between gap-2">
                                <span className="text-sm font-semibold text-[#10243B]">{n.title}</span>
                                <span className="text-xs text-[#64748B] tabular-nums shrink-0">{n.time}</span>
                              </div>
                              <p className="text-xs text-[#516071] mt-1 leading-relaxed">{n.detail}</p>
                            </li>
                          ))}
                        </ul>
                      </section>
                    )}
                  </div>
                </div>
              )}

              {/* DOWNLOADS TAB */}
              {activeTab === 'downloads' && (
                <section className="bg-white border border-[#E5EAF0] rounded-xl overflow-hidden">
                  <div className="px-6 py-4 border-b border-[#E5EAF0]">
                    <h1 className="text-lg font-bold text-[#10243B]">Download Aset & Panduan</h1>
                    <p className="text-xs text-[#516071] mt-0.5">Berkas digital yang terbuka setelah pembayaran terverifikasi.</p>
                  </div>
                  <ul className="divide-y divide-[#E5EAF0]">
                    {DEMO_DOWNLOADS.map((item) => (
                      <li key={item.id} className="px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                          <p className="text-sm font-semibold text-[#10243B]">{item.name}</p>
                          <p className="text-xs text-[#516071] mt-0.5 tabular-nums">
                            Pesanan {item.orderRef} · {item.format} · Diperbarui {item.updatedAt}
                          </p>
                        </div>
                        <button
                          type="button"
                          onClick={() => handleSelectTab('orders')}
                          className="inline-flex items-center gap-1.5 px-3.5 min-h-[40px] rounded-md border border-[#CBD5E1] text-xs font-semibold text-[#10243B] hover:bg-[#F5F7FA] self-start sm:self-center cursor-pointer"
                        >
                          <Download className="w-3.5 h-3.5" />
                          <span>Lihat Akses</span>
                        </button>
                      </li>
                    ))}
                  </ul>
                </section>
              )}

              {/* PROFILE TAB */}
              {activeTab === 'profile' && (
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    setProfileSaved(true);
                    setTimeout(() => setProfileSaved(false), 2500);
                  }}
                  className="bg-white border border-[#E5EAF0] rounded-xl p-6 max-w-xl space-y-4"
                >
                  <div>
                    <h1 className="text-lg font-bold text-[#10243B]">Profil & Pengaturan Akun</h1>
                    <p className="text-xs text-[#516071] mt-0.5">Perbarui informasi kontak dan identitas bisnis Anda.</p>
                  </div>

                  <div>
                    <label htmlFor="dash-name" className="block text-xs font-semibold text-[#10243B] mb-1.5">
                      Nama Lengkap
                    </label>
                    <input
                      id="dash-name"
                      type="text"
                      value={profileName}
                      onChange={(e) => setProfileName(e.target.value)}
                      className={`w-full ${isMobile ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#CBD5E1] rounded-md bg-white text-[#172B40]`}
                    />
                  </div>

                  <div>
                    <label htmlFor="dash-biz" className="block text-xs font-semibold text-[#10243B] mb-1.5">
                      Nama Bisnis / Perusahaan
                    </label>
                    <input
                      id="dash-biz"
                      type="text"
                      value={profileBusiness}
                      onChange={(e) => setProfileBusiness(e.target.value)}
                      className={`w-full ${isMobile ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#CBD5E1] rounded-md bg-white text-[#172B40]`}
                    />
                  </div>

                  <div>
                    <label htmlFor="dash-email" className="block text-xs font-semibold text-[#10243B] mb-1.5">
                      Email Akun
                    </label>
                    <input
                      id="dash-email"
                      type="email"
                      value={profileEmail}
                      onChange={(e) => setProfileEmail(e.target.value)}
                      className={`w-full ${isMobile ? 'h-12' : 'h-11'} px-3.5 text-sm border border-[#CBD5E1] rounded-md bg-white text-[#172B40]`}
                    />
                  </div>

                  <div className="pt-2 flex items-center gap-3">
                    <button
                      type="submit"
                      className={`px-5 ${isMobile ? 'min-h-[48px]' : 'min-h-[44px]'} bg-[#10243B] text-white text-sm font-semibold rounded-md hover:bg-[#1E3149] cursor-pointer`}
                    >
                      Simpan Perubahan
                    </button>
                    {profileSaved && <span className="text-sm font-medium text-[#16A36A]">Perubahan disimpan.</span>}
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
