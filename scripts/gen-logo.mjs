import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const root = process.cwd();
const designDir = path.join(root, 'design', 'logo');
const publicDir = path.join(root, 'public', 'brand');
fs.mkdirSync(designDir, { recursive: true });
fs.mkdirSync(publicDir, { recursive: true });

// Marca: barra verde-pix escura e o N em tinta neutra, sem bloco saturado.
const mark = (bg, paper, ink) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
  <rect x="10" y="10" width="5" height="44" fill="#0B5C46"/>
  <path d="M24 46V18l20 28V18" stroke="${ink}" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
`;
const wordmark = (bg, paper, ink, text) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 208 64" fill="none">
  <rect x="8" y="12" width="4" height="40" fill="#0B5C46"/>
  <path d="M20 44V20l16 24V20" stroke="${ink}" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="52" y="43" fill="${text}" font-family="Inter, system-ui, sans-serif" font-size="30" font-weight="600" letter-spacing="-0.5">Nulva</text>
</svg>
`;

const files = {
  'mark-light.svg': mark('#FFFFFF', '#FFFFFF', '#1A1D21'),
  'mark-dark.svg': mark('#FFFFFF', '#FFFFFF', '#1A1D21'),
  'mark-mono.svg': mark('#FFFFFF', '#FFFFFF', '#1A1D21'),
  'logo-light.svg': wordmark('#FFFFFF', '#FFFFFF', '#1A1D21', '#1A1D21'),
  'logo-dark.svg': wordmark('#FFFFFF', '#FFFFFF', '#1A1D21', '#1A1D21'),
  'logo-mono.svg': wordmark('#FFFFFF', '#FFFFFF', '#1A1D21', '#1A1D21'),
};

for (const [name, content] of Object.entries(files)) {
  fs.writeFileSync(path.join(designDir, name), content);
  fs.writeFileSync(path.join(publicDir, name), content);
}
fs.writeFileSync(path.join(root, 'public', 'favicon.svg'), files['mark-light.svg']);

const manifest = {
  name: 'Nulva',
  short_name: 'Nulva',
  description: 'Cobrança Pix com QR e conferência, para MEI e autônomo. Demonstração.',
  lang: 'pt-BR',
  start_url: '/cobrancas',
  display: 'standalone',
  background_color: '#FFFFFF',
  theme_color: '#FFFFFF',
  icons: [
    { src: '/brand/icon-192.png', sizes: '192x192', type: 'image/png' },
    { src: '/brand/icon-512.png', sizes: '512x512', type: 'image/png' },
    { src: '/brand/icon-512-maskable.png', sizes: '512x512', type: 'image/png', purpose: 'maskable' },
  ],
};
fs.writeFileSync(path.join(root, 'public', 'manifest.webmanifest'), JSON.stringify(manifest, null, 2) + '\n');

const chrome = ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser'].find((p) => fs.existsSync(p));
if (!chrome) {
  console.log('SVGs e manifest gerados (Chrome não encontrado para os PNGs).');
  process.exit(0);
}

const render = (html, w, h, outs) => {
  const tmp = path.join(designDir, `_tmp_${w}x${h}.html`);
  fs.writeFileSync(tmp, html);
  execFileSync(chrome, ['--headless=new', '--disable-gpu', '--no-sandbox', '--hide-scrollbars', `--window-size=${w},${h}`, `--screenshot=${outs[0]}`, `file://${tmp}`], { stdio: 'pipe' });
  fs.unlinkSync(tmp);
  outs.slice(1).forEach((o) => fs.copyFileSync(outs[0], o));
};
const both = (n) => [path.join(designDir, n), path.join(publicDir, n)];
const icon = (size, pad) => `<!doctype html><html><body style="margin:0;width:${size}px;height:${size}px;display:grid;place-items:center;background:#FFFFFF;overflow:hidden"><div style="width:${size - pad * 2}px;height:${size - pad * 2}px">${files['mark-light.svg']}</div></body></html>`;
render(icon(192, 0), 192, 192, both('icon-192.png'));
render(icon(512, 0), 512, 512, both('icon-512.png'));
render(icon(512, 70), 512, 512, both('icon-512-maskable.png'));
render(icon(180, 0), 180, 180, both('apple-touch-icon.png'));

const fontCss = (file, family, weight) => `@font-face{font-family:'${family}';font-weight:${weight};src:url('file://${path.join(root, 'node_modules', file)}')}`;
const og = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"/><style>
${fontCss('@fontsource/inter/files/inter-latin-400-normal.woff2', 'Inter', 400)}
${fontCss('@fontsource/inter/files/inter-latin-600-normal.woff2', 'Inter', 600)}
body{margin:0;width:1280px;height:640px;background:#FFFFFF;color:#1A1D21;border-top:6px solid #0B5C46;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:space-between;padding:0 96px;box-sizing:border-box}
.brand{display:flex;align-items:center;gap:14px;font-size:28px;font-weight:600;letter-spacing:-0.5px}
h1{margin:28px 0 18px;font-size:56px;line-height:1.12;font-weight:600;letter-spacing:-1px}
p{margin:0;font-size:22px;line-height:1.45;color:#5F6B7A;max-width:540px}
.eyebrow{font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:#5F6B7A}
.ficha{width:380px;background:#fff;color:#1A1D21;border:1px solid #E3E6EA;border-top:3px solid #0B5C46;border-radius:6px;padding:28px}
.ficha .valor{font-size:44px;font-weight:600;letter-spacing:-0.5px;margin:8px 0 6px}
.ficha .desc{font-size:18px;color:#5F6B7A}
.picote{border-top:1px solid #E3E6EA;margin:22px 0 18px}
.stamp{display:inline-flex;align-items:center;gap:8px;border:1px solid #E3E6EA;border-left:3px solid #0B5C46;border-radius:6px;padding:8px 14px;color:#0B5C46;font-size:20px;font-weight:600}
.stamp svg{width:26px;height:26px}
</style></head><body>
<div><div class="brand"><div style="width:56px;height:56px">${files['mark-dark.svg']}</div>Nulva</div>
<h1>Emitiu.<br>Conferiu.<br>Deu baixa.</h1><p>Cobrança Pix com QR e conferência para MEI e autônomo. Demonstração, nenhum dinheiro real.</p></div>
<div class="ficha"><p class="eyebrow">Ficha de cobrança</p><div class="valor">R$ 180,00</div><div class="desc">Manutenção mensal</div>
<div class="picote"></div>
<span class="stamp"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.8 8.6l3.4 3.4 7-7.4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Quitado</span></div>
</body></html>`;
render(og, 1280, 640, both('og.png'));
console.log('Logos, favicon, manifest, ícones PWA e OG gerados.');
