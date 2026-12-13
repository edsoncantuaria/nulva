import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const root = process.cwd();
const designDir = path.join(root, 'design', 'logo');
const publicDir = path.join(root, 'public', 'brand');
fs.mkdirSync(designDir, { recursive: true });
fs.mkdirSync(publicDir, { recursive: true });

// Marca "Campo Pix": quadrado verde-Pix com ficha de cobrança, picote inferior e visto carimbado.
const slip = (paper, ink) => `  <path d="M17 11h30a3 3 0 0 1 3 3v36a3 3 0 0 1-3 3H17a3 3 0 0 1-3-3V14a3 3 0 0 1 3-3z" fill="${paper}"/>
  <circle cx="32" cy="27" r="9.5" stroke="${ink}" stroke-width="3.2"/>
  <path d="M27.4 27.4l3.3 3.3 6-6.6" stroke="${ink}" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M20 43h24" stroke="${ink}" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="1 5"/>`;

const mark = (bg, paper, ink) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
  <rect width="64" height="64" rx="14" fill="${bg}"/>
${slip(paper, ink)}
</svg>
`;
const wordmark = (bg, paper, ink, text) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 208 64" fill="none">
  <rect width="64" height="64" rx="14" fill="${bg}"/>
${slip(paper, ink)}
  <text x="80" y="44" fill="${text}" font-family="'Space Grotesk', system-ui, sans-serif" font-size="36" font-weight="700" letter-spacing="-1">Nulva</text>
</svg>
`;

const files = {
  'mark-light.svg': mark('#0E7A5F', '#FFFFFF', '#0A4A3A'),
  'mark-dark.svg': mark('#FFFFFF', '#0E7A5F', '#FFFFFF'),
  'mark-mono.svg': mark('#12251E', '#FFFFFF', '#12251E'),
  'logo-light.svg': wordmark('#0E7A5F', '#FFFFFF', '#0A4A3A', '#12251E'),
  'logo-dark.svg': wordmark('#FFFFFF', '#0E7A5F', '#FFFFFF', '#FFFFFF'),
  'logo-mono.svg': wordmark('#12251E', '#FFFFFF', '#12251E', '#12251E'),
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
  background_color: '#0E7A5F',
  theme_color: '#0E7A5F',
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
const icon = (size, pad) => `<!doctype html><html><body style="margin:0;width:${size}px;height:${size}px;display:grid;place-items:center;background:#0E7A5F;overflow:hidden"><div style="width:${size - pad * 2}px;height:${size - pad * 2}px">${files['mark-light.svg']}</div></body></html>`;
render(icon(192, 0), 192, 192, both('icon-192.png'));
render(icon(512, 0), 512, 512, both('icon-512.png'));
render(icon(512, 70), 512, 512, both('icon-512-maskable.png'));
render(icon(180, 0), 180, 180, both('apple-touch-icon.png'));

const fontCss = (file, family, weight) => `@font-face{font-family:'${family}';font-weight:${weight};src:url('file://${path.join(root, 'node_modules', file)}')}`;
const og = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"/><style>
${fontCss('@fontsource/space-grotesk/files/space-grotesk-latin-700-normal.woff2', 'Space Grotesk', 700)}
${fontCss('@fontsource/inter/files/inter-latin-400-normal.woff2', 'Inter', 400)}
${fontCss('@fontsource/inter/files/inter-latin-600-normal.woff2', 'Inter', 600)}
${fontCss('@fontsource/jetbrains-mono/files/jetbrains-mono-latin-700-normal.woff2', 'JetBrains Mono', 700)}
body{margin:0;width:1280px;height:640px;background:#0E7A5F;color:#FFFFFF;font-family:'Inter',sans-serif;display:flex;align-items:center;justify-content:space-between;padding:0 96px;box-sizing:border-box}
.brand{display:flex;align-items:center;gap:16px;font-family:'Space Grotesk',sans-serif;font-size:32px;font-weight:700}
h1{margin:30px 0 20px;font-family:'Space Grotesk',sans-serif;font-size:78px;line-height:1.02;font-weight:700;letter-spacing:-0.03em}
p{margin:0;font-size:24px;line-height:1.4;color:#E6F6EE;max-width:540px}
.eyebrow{font-family:'JetBrains Mono',monospace;font-size:13px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#46594F}
.stack{position:relative;width:390px}
.stack::before{content:'';position:absolute;inset:-14px 16px 14px;background:#F3F2E9;border:1px solid #CFD3C6;border-radius:10px;opacity:.92}
.ficha{position:relative;background:#fff;color:#12251E;border:1px solid #CFD3C6;border-top:4px solid #0A5C47;border-radius:10px;padding:30px;box-shadow:0 24px 48px rgba(5,40,30,.35)}
.ficha .valor{font-family:'Space Grotesk',sans-serif;font-size:56px;font-weight:700;letter-spacing:-.02em;margin:8px 0 6px}
.ficha .desc{font-size:19px;color:#46594F}
.picote{position:relative;border-top:2px dashed #CFD3C6;margin:22px -30px 18px}
.picote::before,.picote::after{content:'';position:absolute;top:-11px;width:20px;height:20px;border-radius:50%;background:#0E7A5F}
.picote::before{left:-10px}
.picote::after{right:-10px}
.stamp{display:inline-flex;align-items:center;gap:10px;border:3px solid #0A4A3A;outline:1.5px solid #0A4A3A;outline-offset:3px;border-radius:8px;padding:8px 18px;color:#0A4A3A;font-family:'Space Grotesk',sans-serif;font-size:24px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;transform:rotate(-3deg)}
.stamp svg{width:24px;height:24px}
</style></head><body>
<div><div class="brand"><div style="width:56px;height:56px">${files['mark-dark.svg']}</div>Nulva</div>
<h1>Emitiu.<br>Conferiu.<br>Deu baixa.</h1><p>Pilha de fichas Pix sobre mesa verde: QR, parcelas e conferência. Demonstração, nenhum dinheiro real.</p></div>
<div class="stack"><div class="ficha"><p class="eyebrow">Ficha NV-0141</p><div class="valor">R$ 180,00</div><div class="desc">Manutenção mensal · 3x</div>
<div class="picote"></div>
<span class="stamp"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.8 8.6l3.4 3.4 7-7.4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Quitado</span></div></div>
</body></html>`;
render(og, 1280, 640, both('og.png'));
console.log('Logos, favicon, manifest, ícones PWA e OG gerados.');
