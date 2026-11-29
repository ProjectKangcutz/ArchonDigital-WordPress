import { FolderTree, Layers, ShieldCheck, Terminal, Palette, Package } from 'lucide-react';

const REPO_COMPONENTS = [
  {
    name: 'themes/archondigital-theme/',
    role: 'Native WordPress Block Theme (Gutenberg / FSE)',
    items: ['style.css & theme.json (v3)', 'templates/ (index, page, single, 404)', 'parts/ (header, footer) & patterns/', 'assets/css, js, images & languages/'],
  },
  {
    name: 'plugins/archondigital-core/',
    role: 'Plugin Inti & Kerangka Portfolio',
    items: ['Namespace ArchonDigital\\Core', 'PSR-4 style Autoloader & Lifecycle Hooks', 'PortfolioModule (Stub Tahap 2)', 'SecurityHelpers & AdminMenu'],
  },
  {
    name: 'plugins/archondigital-client-portal/',
    role: 'Kerangka Portal Klien',
    items: ['AuthModule & DashboardModule', 'BriefModule (Client Brief)', 'ServiceOrderModule (Pemesanan Jasa)', 'CommunicationModule (Komunikasi Admin)'],
  },
  {
    name: 'plugins/archondigital-payments/',
    role: 'Kerangka Invoice & Pembayaran',
    items: ['InvoiceModule & CheckoutModule', 'MidtransGatewayStub (Tanpa Kredensial)', 'WebhookEndpointStub (REST API)', 'Independen terhadap urutan aktivasi'],
  },
];

const DESIGN_TOKENS = [
  { label: 'Archon Navy', hex: '#10243B', textClass: 'text-white' },
  { label: 'Archon Cyan', hex: '#29D5E8', textClass: 'text-[#10243B]' },
  { label: 'Pure White', hex: '#FFFFFF', textClass: 'text-[#10243B] border border-[#D8E2EE]' },
  { label: 'Light Surface', hex: '#F3F6FA', textClass: 'text-[#10243B] border border-[#D8E2EE]' },
];

export default function App() {
  return (
    <div className="min-h-screen bg-white text-[#10243B] flex flex-col">
      <header className="border-b border-[#D8E2EE] bg-white">
        <div className="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-8 h-8 rounded bg-[#10243B] flex items-center justify-center text-[#29D5E8] font-bold text-sm">
              AD
            </div>
            <span className="font-bold text-lg tracking-tight" style={{ fontFamily: 'var(--font-heading)' }}>
              ArchonDigital
            </span>
          </div>
          <span className="text-xs font-semibold uppercase tracking-wider text-[#475569]">
            Tahap 1 — Fondasi WordPress
          </span>
        </div>
      </header>

      <main className="flex-1">
        <section className="bg-[#F3F6FA] border-b border-[#D8E2EE] py-12 px-6">
          <div className="max-w-6xl mx-auto">
            <p className="text-xs font-semibold uppercase tracking-widest text-[#10243B] mb-2">
              archondigital.web.id
            </p>
            <h1 className="text-3xl md:text-4xl font-extrabold text-[#10243B] tracking-tight mb-4">
              Fondasi Repository WordPress Modular
            </h1>
            <p className="text-base text-[#475569] max-w-3xl leading-relaxed">
              Struktur repository bersih untuk pengembangan lokal di Laragon: satu native Block Theme berbasis Gutenberg/FSE dan tiga kerangka plugin modular tanpa WordPress Core, database, maupun kredensial rahasia di dalam Git.
            </p>
          </div>
        </section>

        <section className="max-w-6xl mx-auto px-6 py-12 space-y-12">
          <div>
            <div className="flex items-center gap-2 mb-6">
              <Palette className="w-5 h-5 text-[#10243B]" />
              <h2 className="text-xl font-bold text-[#10243B]">Identitas Visual & Tipografi</h2>
            </div>
            <div className="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
              {DESIGN_TOKENS.map((token) => (
                <div key={token.hex} className="rounded-lg overflow-hidden border border-[#D8E2EE] bg-white">
                  <div
                    className={`h-20 p-3 flex items-end font-mono text-xs font-semibold ${token.textClass}`}
                    style={{ backgroundColor: token.hex }}
                  >
                    {token.hex}
                  </div>
                  <div className="px-3 py-2 text-sm font-medium text-[#10243B]">{token.label}</div>
                </div>
              ))}
            </div>
            <div className="grid md:grid-cols-2 gap-4">
              <div className="p-4 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE]">
                <span className="text-xs font-semibold uppercase tracking-wider text-[#475569]">Heading Font</span>
                <p className="text-xl font-bold text-[#10243B] mt-1" style={{ fontFamily: 'var(--font-heading)' }}>
                  Manrope — Judul & Hierarki Utama
                </p>
              </div>
              <div className="p-4 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE]">
                <span className="text-xs font-semibold uppercase tracking-wider text-[#475569]">Body Font</span>
                <p className="text-base text-[#10243B] mt-2">
                  Inter — Teks isi, formulir, dan antarmuka Gutenberg yang bersih serta mudah dibaca.
                </p>
              </div>
            </div>
          </div>

          <div>
            <div className="flex items-center gap-2 mb-6">
              <FolderTree className="w-5 h-5 text-[#10243B]" />
              <h2 className="text-xl font-bold text-[#10243B]">Komponen Repository</h2>
            </div>
            <div className="grid md:grid-cols-2 gap-6">
              {REPO_COMPONENTS.map((comp) => (
                <div key={comp.name} className="p-6 rounded-lg border border-[#D8E2EE] bg-white">
                  <div className="flex items-center gap-2 mb-1">
                    {comp.name.startsWith('themes/') ? (
                      <Layers className="w-4 h-4 text-[#29D5E8]" />
                    ) : (
                      <Package className="w-4 h-4 text-[#29D5E8]" />
                    )}
                    <code className="text-sm font-bold text-[#10243B]">{comp.name}</code>
                  </div>
                  <p className="text-sm text-[#475569] mb-4">{comp.role}</p>
                  <ul className="space-y-1.5 text-sm text-[#10243B]">
                    {comp.items.map((item) => (
                      <li key={item} className="flex items-start gap-2">
                        <span className="text-[#29D5E8] font-bold">•</span>
                        <span>{item}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              ))}
            </div>
          </div>

          <div className="grid md:grid-cols-2 gap-6">
            <div className="p-6 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE]">
              <div className="flex items-center gap-2 mb-3">
                <Terminal className="w-5 h-5 text-[#10243B]" />
                <h3 className="text-lg font-bold text-[#10243B]">Sinkronisasi Laragon</h3>
              </div>
              <p className="text-sm text-[#475569] leading-relaxed mb-3">
                Hubungkan folder <code>themes/</code> dan <code>plugins/</code> ke instalasi WordPress baru di Laragon menggunakan Directory Junction (<code>mklink /J</code>) seperti dijelaskan di <code>docs/local-installation-laragon.md</code>.
              </p>
            </div>
            <div className="p-6 rounded-lg bg-[#F3F6FA] border border-[#D8E2EE]">
              <div className="flex items-center gap-2 mb-3">
                <ShieldCheck className="w-5 h-5 text-[#10243B]" />
                <h3 className="text-lg font-bold text-[#10243B]">Keamanan & Git</h3>
              </div>
              <p className="text-sm text-[#475569] leading-relaxed mb-3">
                WordPress Core, <code>wp-config.php</code>, file <code>.sql</code>, folder <code>uploads/</code>, log, dan secret dikecualikan melalui <code>.gitignore</code> dan <code>docs/security-policy.md</code>.
              </p>
            </div>
          </div>
        </section>
      </main>

      <footer className="bg-[#10243B] text-white py-6 px-6">
        <div className="max-w-6xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 text-sm">
          <span className="font-semibold" style={{ fontFamily: 'var(--font-heading)' }}>
            ArchonDigital
          </span>
          <span className="text-[#F3F6FA]/80">
            Tahap 1 — Fondasi Teknis WordPress (Gutenberg / FSE)
          </span>
        </div>
      </footer>
    </div>
  );
}
