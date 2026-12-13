import { chromium } from '@playwright/test';
import { spawn } from 'node:child_process';
import { mkdirSync, existsSync, rmSync } from 'node:fs';
import { setTimeout as wait } from 'node:timers/promises';
import path from 'node:path';
import { execSync } from 'node:child_process';

const port = 18032;
const base = `http://127.0.0.1:${port}`;
const root = process.cwd();
const outDir = path.join(root, 'docs', 'screenshots');
const assetsDir = path.join(root, 'docs', 'assets');
mkdirSync(outDir, { recursive: true });
mkdirSync(assetsDir, { recursive: true });

const bannedSubstrings = ['lorem ipsum', '[object Object]'];
const bannedWords = ['undefined', 'nan'];

async function assertClean(page, name) {
  const body = await page.locator('body').innerText();
  const lower = body.toLowerCase();
  for (const token of bannedSubstrings) {
    if (lower.includes(token.toLowerCase())) throw new Error(`Texto proibido "${token}" encontrado em ${name}`);
  }
  for (const token of bannedWords) {
    const re = new RegExp(`\\b${token}\\b`, 'i');
    if (re.test(body)) throw new Error(`Texto proibido "${token}" encontrado em ${name}`);
  }
}

async function snap(page, name, opts = {}) {
  await assertClean(page, name);
  const file = path.join(outDir, `${name}.png`);
  await page.screenshot({ path: file, fullPage: false, ...opts });
  console.log(`ok ${name}.png`);
}

async function run() {
  let server = null;
  if (!process.env.SHOTS_BASE) {
    const db = path.join(root, 'database', 'screenshots.sqlite');
    if (existsSync(db)) rmSync(db);
    server = spawn('bash', ['-lc', `rm -f database/screenshots.sqlite && touch database/screenshots.sqlite && php artisan migrate:fresh --seed --force && php artisan serve --host=127.0.0.1 --port=${port}`], {
      cwd: root,
      env: { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: 'database/screenshots.sqlite', NULVA_DEMO_TOKEN: 'shot-token', APP_ENV: 'local', APP_URL: base, MAIL_MAILER: 'log', SESSION_DRIVER: 'file', CACHE_STORE: 'file', QUEUE_CONNECTION: 'sync' },
      stdio: ['ignore', 'pipe', 'pipe'],
    });
    server.stdout.on('data', d => process.stdout.write(String(d)));
    server.stderr.on('data', d => process.stderr.write(String(d)));
    let up = false;
    for (let i = 0; i < 60; i++) {
      try { const r = await fetch(`${base}/up`); if (r.ok) { up = true; break; } } catch {}
      await wait(1000);
    }
    if (!up) { server.kill('SIGTERM'); throw new Error('Servidor não subiu para screenshots'); }
  } else {
    // server already running
  }

  const browser = await chromium.launch({ headless: true, args: ['--disable-dev-shm-usage','--no-sandbox'] });
  // Capturas e GIF saem no estado final: com movimento reduzido o app não faz animação de entrada.
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, locale: 'pt-BR', deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const page = await context.newPage();

  // landing (hero) desktop
  await page.goto(base + '/', { waitUntil: 'networkidle' });
  await snap(page, 'hero');
  await snap(page, 'landing', { fullPage: true });

  // og 1280x640
  await page.setViewportSize({ width: 1280, height: 640 });
  await page.goto(base + '/', { waitUntil: 'networkidle' });
  await snap(page, 'og');
  await page.setViewportSize({ width: 1440, height: 900 });

  // login
  await page.goto(base + '/entrar', { waitUntil: 'networkidle' });
  await page.getByLabel('E-mail').fill('demo@nulva.example');
  await page.getByLabel('Senha').fill('nulva-demo-2026');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await page.waitForURL('**/cobrancas**');
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(400);
  await snap(page, 'cobrancas');

  // nova cobranca
  await page.goto(base + '/cobrancas/nova', { waitUntil: 'networkidle' });
  await page.getByLabel('Valor da cobrança').fill('180,00');
  await page.getByLabel('Descrição', { exact: true }).fill('Consultoria de design');
  await page.getByLabel('Nome do pagador').fill('Marina Costa');
  await page.waitForTimeout(300);
  await snap(page, 'nova-cobranca');

  // cria cobrança -> ficha
  await page.getByRole('button', { name: 'Gerar ficha' }).click();
  await page.waitForURL(/\/cobrancas\/\d+/);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(300);
  await snap(page, 'ficha');

  // conferencia
  await page.goto(base + '/conferencia', { waitUntil: 'networkidle' });
  await snap(page, 'conferencia');

  // importar extrato
  await page.goto(base + '/conciliacao/extrato', { waitUntil: 'networkidle' });
  await snap(page, 'importar-extrato');

  // recibo: cria + simula pagamento
  await page.goto(base + '/cobrancas/nova', { waitUntil: 'networkidle' });
  await page.getByLabel('Valor da cobrança').fill('25,00');
  await page.getByLabel('Descrição', { exact: true }).fill('Aula avulsa');
  await page.getByLabel('Nome do pagador').fill('João Silva');
  await page.getByRole('button', { name: 'Gerar ficha' }).click();
  await page.waitForURL(/\/cobrancas\/\d+/);
  await page.waitForLoadState('networkidle');
  await page.getByText('Simular pagamento (demo)').click();
  const sim = page.getByRole('button', { name: 'Pagar o valor exato' });
  await sim.click();
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(400);
  const receiptLink = page.locator('a[href*="/recibo"]').first();
  if (await receiptLink.isVisible().catch(() => false)) {
    await receiptLink.click();
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(300);
  }
  await snap(page, 'recibo');

  // parcelado: ficha do dono, ficha pública, parcial e recibo por parcela
  await page.goto(base + '/cobrancas/nova', { waitUntil: 'networkidle' });
  await page.getByLabel('Valor da cobrança').fill('300,00');
  await page.getByRole('button', { name: 'Parcelado' }).click();
  await page.getByRole('button', { name: /Número de parcelas/ }).click();
  await page.getByRole('option', { name: '3x' }).click();
  await page.getByLabel('Descrição', { exact: true }).fill('Projeto de identidade visual');
  await page.getByLabel('Nome do pagador').fill('Beatriz Rocha');
  await page.waitForTimeout(300);
  await page.getByRole('button', { name: /Prévia ao vivo/ }).click();
  await page.waitForTimeout(200);
  await snap(page, 'nova-cobranca-parcelada');
  await page.getByRole('button', { name: 'Gerar ficha' }).click();
  await page.waitForURL(/\/cobrancas\/\d+/);
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(300);
  await page.getByRole('button', { name: 'Mais ações da cobrança' }).click();
  const whats = await page.getByRole('menuitem', { name: 'Compartilhar por WhatsApp' }).getAttribute('href');
  const publicPath = decodeURIComponent(whats ?? '').match(/\/p\/[A-Za-z0-9]+/)?.[0];
  if (!publicPath) throw new Error('Link público da cobrança parcelada não encontrado');
  await snap(page, 'ficha-parcelada');
  await page.keyboard.press('Escape');

  await page.goto(base + publicPath, { waitUntil: 'networkidle' });
  await page.getByRole('button', { name: /Simular pagamento deste QR/ }).click();
  await page.waitForLoadState('networkidle');
  await page.goto(`${base}${publicPath}?parcela=2`, { waitUntil: 'networkidle' });
  await page.getByRole('button', { name: /Pagar parte/ }).click();
  await page.getByRole('button', { name: /Metade/ }).click();
  await page.getByRole('button', { name: 'Gerar QR para este valor' }).click();
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(300);
  await snap(page, 'ficha-publica-parcial');
  await page.getByRole('button', { name: /Simular pagamento deste QR/ }).click();
  await page.waitForLoadState('networkidle');
  await page.waitForTimeout(300);
  await snap(page, 'ficha-publica-parcelas');

  await page.goto(`${base}${publicPath}/parcela/1/recibo`, { waitUntil: 'networkidle' });
  await snap(page, 'recibo-parcela');

  // mobile
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(base + '/', { waitUntil: 'networkidle' });
  await snap(page, 'landing-mobile');
  await page.goto(base + '/cobrancas', { waitUntil: 'networkidle' });
  await page.waitForTimeout(300);
  await snap(page, 'cobrancas-mobile');

  // GIF frames (fluxo real: landing -> nova -> ficha -> pago)
  const framesDir = path.join(assetsDir, 'frames');
  mkdirSync(framesDir, { recursive: true });
  const desktop = await browser.newContext({ viewport: { width: 1280, height: 720 }, locale: 'pt-BR', deviceScaleFactor: 1, reducedMotion: 'reduce' });
  const p = await desktop.newPage();
  let i = 0;
  const frame = async (ms = 900) => { await p.waitForTimeout(ms); await p.screenshot({ path: path.join(framesDir, `f${String(i++).padStart(2,'0')}.png`) }); };

  await p.goto(base + '/', { waitUntil: 'networkidle' });
  await frame(400); await frame(900); await frame(900); // segura a landing no GIF

  await p.goto(base + '/entrar', { waitUntil: 'networkidle' });
  await p.getByLabel('E-mail').fill('demo@nulva.example');
  await p.getByLabel('Senha').fill('nulva-demo-2026');
  await p.getByRole('button', { name: 'Entrar' }).click();
  await p.waitForURL('**/cobrancas**');
  await p.goto(base + '/cobrancas/nova', { waitUntil: 'networkidle' });
  await frame(500);
  await p.getByLabel('Valor da cobrança').fill('120,00');
  await p.getByLabel('Descrição', { exact: true }).fill('Revisão de texto');
  await p.getByLabel('Nome do pagador').fill('Carlos Nogueira');
  await frame(700);
  await p.getByRole('button', { name: 'Gerar ficha' }).click();
  await p.waitForURL(/\/cobrancas\/\d+/);
  await p.waitForLoadState('networkidle');
  await frame(900);
  await p.getByText('Simular pagamento (demo)').click();
  await p.getByRole('button', { name: 'Pagar o valor exato' }).click();
  await p.waitForLoadState('networkidle');
  await frame(1200);

  await desktop.close();
  await context.close();
  await browser.close();
  if (server) server.kill('SIGTERM');

  // build gif with ffmpeg
  try {
    execSync(`ffmpeg -y -framerate 2 -i ${framesDir}/f%02d.png -vf "fps=2,scale=960:-1:flags=lanczos,split[s0][s1];[s0]palettegen=max_colors=128[p];[s1][p]paletteuse=dither=bayer" -loop 0 ${path.join(assetsDir, 'preview.gif')}`, { stdio: 'inherit' });
    rmSync(framesDir, { recursive: true, force: true });
    console.log('ok preview.gif');
  } catch (e) {
    console.error('gif falhou', e.message);
  }

  console.log('screenshots done');
}

run().catch(e => { console.error(e); process.exit(1); });
