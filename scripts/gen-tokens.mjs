import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const tokens = JSON.parse(fs.readFileSync(path.join(root, 'design', 'tokens.json'), 'utf8'));
const cssOutPath = path.join(root, 'resources', 'css', 'tokens.css');
const checkMode = process.argv.includes('--check');
const c = tokens.color;

const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
const lum = (hex) => {
  const [r, g, b] = rgb(hex).map((v) => {
    const s = v / 255;
    return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
  });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
const contrast = (a, b) => {
  const [hi, lo] = [lum(a), lum(b)].sort((x, y) => y - x);
  return (hi + 0.05) / (lo + 0.05);
};

const pairs = [
  ['field-ink/background (texto sobre o campo verde-Pix)', c['field-ink'], c.background],
  ['field-muted/background (texto secundário sobre o campo verde-Pix)', c['field-muted'], c.background],
  ['field-ink/field-deep (barra superior verde-profundo)', c['field-ink'], c['field-deep']],
  ['field-muted/field-deep (itens da barra superior verde-profundo)', c['field-muted'], c['field-deep']],
  ['foreground/sheet', c.foreground, c.sheet],
  ['foreground/card', c.foreground, c.card],
  ['muted-foreground/sheet', c['muted-foreground'], c.sheet],
  ['muted-foreground/card', c['muted-foreground'], c.card],
  ['muted-foreground/muted', c['muted-foreground'], c.muted],
  ['primary-foreground/primary (botão sobre a ficha)', c['primary-foreground'], c.primary],
  ['primary/card (link verde-pix escuro)', c.primary, c.card],
  ['primary/sheet (link verde-pix escuro)', c.primary, c.sheet],
  ['success/card (carimbo quitado)', c.success, c.card],
  ['success/success-soft (quitado sobre tinta)', c.success, c['success-soft']],
  ['success/sheet', c.success, c.sheet],
  ['waiting-text/card (ficha vazada pendente)', c['waiting-text'], c.card],
  ['waiting-text/waiting-soft (pendente sobre tinta)', c['waiting-text'], c['waiting-soft']],
  ['waiting-text/sheet', c['waiting-text'], c.sheet],
  ['destructive/card (carimbo vencido)', c.destructive, c.card],
  ['destructive/destructive-soft (vencido sobre tinta)', c.destructive, c['destructive-soft']],
  ['destructive/sheet', c.destructive, c.sheet],
];
// Elementos que não são texto (bordas de campo e traço do pendente) precisam de 3:1.
const nonText = [
  ['input/card (borda de campo)', c.input, c.card],
  ['waiting-line/card (traço da ficha vazada)', c['waiting-line'], c.card],
];
for (const [list, min] of [[pairs, 4.5], [nonText, 3]]) {
  for (const [label, a, b] of list) {
    const ratio = contrast(a, b);
    if (ratio < min) {
      console.error(`FALHA WCAG AA ${label}: ${ratio.toFixed(2)}:1 < ${min}:1`);
      process.exit(1);
    }
  }
}

const css = [
  '/* Gerado por scripts/gen-tokens.mjs a partir de design/tokens.json. Não edite à mão. */',
  ':root {',
  ...Object.entries(c).map(([k, v]) => `  --n-${k}: ${v};`),
  ...Object.entries(tokens.radius).map(([k, v]) => `  --n-radius-${k}: ${v};`),
  '}',
  '',
  '@theme inline {',
  ...Object.keys(c).map((k) => `  --color-${k}: var(--n-${k});`),
  ...Object.keys(tokens.radius).map((k) => `  --radius-${k}: var(--n-radius-${k});`),
  `  --font-sans: '${tokens.font.sans}', ui-sans-serif, system-ui, sans-serif;`,
  `  --font-display: '${tokens.font.display}', '${tokens.font.sans}', ui-sans-serif, system-ui, sans-serif;`,
  `  --font-mono: '${tokens.font.mono}', ui-monospace, SFMono-Regular, Menlo, monospace;`,
  '}',
  '',
].join('\n');

if (checkMode) {
  const actual = fs.existsSync(cssOutPath) ? fs.readFileSync(cssOutPath, 'utf8') : '';
  if (actual !== css) {
    console.error('resources/css/tokens.css está desatualizado. Rode `npm run tokens`.');
    process.exit(1);
  }
  const walk = (dir) => fs.readdirSync(dir, { withFileTypes: true }).flatMap((e) => {
    const full = path.join(dir, e.name);
    return e.isDirectory() ? walk(full) : full.endsWith('.blade.php') ? [full] : [];
  });
  const bad = [];
  for (const file of walk(path.join(root, 'resources', 'views'))) {
    const m = fs.readFileSync(file, 'utf8').match(/\b(?:bg|text|border)-(?:slate|zinc|gray|neutral|stone|pink|rose|purple|indigo|violet|blue|red|green|yellow)-\d{2,3}\b/);
    if (m) bad.push(`${path.relative(root, file)}: classe solta "${m[0]}"`);
  }
  if (bad.length) {
    console.error('Cores fora dos tokens:\n' + bad.join('\n'));
    process.exit(1);
  }
  console.log('Tokens OK (WCAG AA, CSS sincronizado, views sem cor solta).');
} else {
  fs.writeFileSync(cssOutPath, css);
  console.log('Gerado resources/css/tokens.css');
}
