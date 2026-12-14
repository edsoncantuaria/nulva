import Alpine from 'alpinejs';
import './ui-controls.js';
import { initMorphChevrons } from './morph-chevron';

initMorphChevrons();

window.Alpine = Alpine;

// Confirmação do sistema (alertdialog). Nunca usamos confirm() nativo.
window.nulvaConfirm = (opts) => new Promise((resolve) => {
    window.dispatchEvent(new CustomEvent('nulva-confirm', { detail: { ...opts, resolve } }));
});

// Formulários com data-confirm pedem confirmação no modal antes de enviar.
document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') return;
    event.preventDefault();
    const ok = await window.nulvaConfirm({
        title: form.dataset.confirm,
        text: form.dataset.confirmText || '',
        confirmLabel: form.dataset.confirmLabel || 'Confirmar',
        tone: form.dataset.confirmTone || 'primary',
    });
    if (ok) {
        form.dataset.confirmed = '1';
        form.requestSubmit(event.submitter ?? undefined);
    }
}, true);

// Copiar código copia-e-cola.
Alpine.data('copyCode', (text) => ({
    done: false,
    async copy() {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const ta = document.createElement('textarea');
            ta.value = text;
            document.body.append(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
        }
        this.done = true;
        setTimeout(() => (this.done = false), 2200);
    },
}));

// Menu "…" de ações secundárias (teclado: setas, Esc, Tab).
Alpine.data('actionMenu', () => ({
    open: false,
    items() { return Array.from(this.$refs.panel.querySelectorAll('[role="menuitem"]')); },
    toggle() {
        this.open = !this.open;
        if (this.open) this.$nextTick(() => this.items()[0]?.focus());
    },
    close(focus = false) {
        this.open = false;
        if (focus) this.$refs.trigger.focus();
    },
    move(step) {
        const list = this.items();
        if (!list.length) return;
        const at = list.indexOf(document.activeElement);
        list[(at + step + list.length) % list.length].focus();
    },
}));

// Modal de nova cobrança: abre por evento, por ?nova=1 ou quando a validação volta com erro.
Alpine.data('chargeModal', (startOpen) => ({
    open: !!startOpen,
    preview: false,
    init() {
        if (this.open) this.$nextTick(() => this.focusFirst());
    },
    show() {
        this.open = true;
        this.$nextTick(() => this.focusFirst());
    },
    hide() {
        this.open = false;
        if (new URL(location.href).searchParams.has('nova')) {
            const url = new URL(location.href);
            url.searchParams.delete('nova');
            history.replaceState(null, '', url);
        }
    },
    focusFirst() { document.getElementById('amount')?.focus(); },
    trap(event) {
        const card = document.getElementById('nova-cobranca-modal');
        if (!card) return;
        const focusable = Array.from(card.querySelectorAll('a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), [tabindex]:not([tabindex="-1"])')).filter((el) => el.offsetParent !== null);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    },
}));

// Pilha de fichas na landing: alterna as 4 etapas com teclado (setas, Home, End).
Alpine.data('fichaDeck', (initial = 1) => ({
    active: initial,
    total: 4,
    select(index) {
        this.active = ((index % this.total) + this.total) % this.total;
    },
    step(delta) {
        this.select(this.active + delta);
    },
    onKey(event, index) {
        if (event.key === 'ArrowRight') { event.preventDefault(); this.select(index + 1); this.$nextTick(() => this.$refs['tab' + this.active]?.focus()); }
        else if (event.key === 'ArrowLeft') { event.preventDefault(); this.select(index - 1); this.$nextTick(() => this.$refs['tab' + this.active]?.focus()); }
        else if (event.key === 'Home') { event.preventDefault(); this.select(0); this.$nextTick(() => this.$refs['tab0']?.focus()); }
        else if (event.key === 'End') { event.preventDefault(); this.select(this.total - 1); this.$nextTick(() => this.$refs['tab' + (this.total - 1)]?.focus()); }
    },
}));

// Popover ⓘ sob demanda (fecha com Esc ou clique fora).
Alpine.data('infoPopover', () => ({
    open: false,
    toggle() { this.open = !this.open; },
    close() { this.open = false; },
}));

// Pré-visualização ao vivo da nova cobrança.
Alpine.data('newCharge', (init) => ({
    amount: init.amount || '',
    description: init.description || '',
    payer: init.payer || '',
    due: init.due,
    mode: init.mode || 'avista',
    installments: Number(init.installments || 3),
    get cents() {
        const raw = String(this.amount).replace(/[^\d,.]/g, '');
        if (!raw) return 0;
        const norm = raw.includes(',') ? raw.replace(/\./g, '').replace(',', '.') : (/^\d{1,3}(\.\d{3})+$/.test(raw) ? raw.replace(/\./g, '') : raw);
        const n = Number(norm);
        return Number.isFinite(n) ? Math.round(n * 100) : 0;
    },
    formatCents(c) {
        return (c / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }).replace(/\u00A0/g, ' ');
    },
    get money() {
        return this.formatCents(this.cents);
    },
    get installmentList() {
        if (this.mode !== 'parcelado') return [];
        const n = Math.max(2, Math.min(12, Number(this.installments) || 2));
        const base = Math.floor(this.cents / n);
        const rem = this.cents % n;
        const [y, m, d] = (this.due || '').split('-').map(Number);
        const list = [];
        for (let i = 0; i < n; i++) {
            let dueText = '';
            if (y && m && d) {
                const targetMonth = (m - 1) + i;
                const dt = new Date(y, targetMonth, 1);
                const lastDay = new Date(dt.getFullYear(), dt.getMonth() + 1, 0).getDate();
                dt.setDate(Math.min(d, lastDay));
                dueText = `${String(dt.getDate()).padStart(2, '0')}/${String(dt.getMonth() + 1).padStart(2, '0')}/${dt.getFullYear()}`;
            }
            list.push({
                number: i + 1,
                cents: base + (i === n - 1 ? rem : 0),
                due: dueText,
            });
        }
        return list;
    },
    get installmentSummary() {
        const list = this.installmentList;
        if (!list.length) return '';
        return `${list.length}x de ${this.formatCents(list[0].cents)}`;
    },
    get dueLabel() {
        if (!this.due) return '';
        const [y, m, d] = this.due.split('-');
        return `${d}/${m}/${y}`;
    },
    setDays(n) {
        const dt = new Date();
        dt.setDate(dt.getDate() + n);
        this.due = `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    },
}));

// Movimento: contadores (KPIs). Com
// prefers-reduced-motion, tudo vai direto ao estado final estático.
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const formatBrl = (cents) => (cents / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

const animateCounter = (el) => {
    const target = parseInt(el.dataset.target, 10) || 0;
    const money = el.hasAttribute('data-money');
    const render = (v) => { el.textContent = money ? formatBrl(v) : String(v); };
    if (reduceMotion) { render(target); return; }
    const t0 = performance.now();
    const dur = 1000;
    const step = (now) => {
        const p = Math.min((now - t0) / dur, 1);
        render(Math.round(target * (1 - Math.pow(1 - p, 3))));
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};
if (reduceMotion || !('IntersectionObserver' in window)) {
    document.querySelectorAll('.counter[data-target]').forEach(animateCounter);
} else {
    const counterIo = new IntersectionObserver((entries) => {
        entries.forEach((e) => { if (e.isIntersecting) { animateCounter(e.target); counterIo.unobserve(e.target); } });
    }, { threshold: 0.4 });
    document.querySelectorAll('.counter[data-target]').forEach((el) => counterIo.observe(el));
}

Alpine.start();

// Prévia do logotipo do recebedor antes de salvar.
document.addEventListener('change', (event) => {
    if (event.target.id !== 'merchant_logo') return;
    const file = event.target.files?.[0];
    const preview = document.getElementById('merchant-logo-preview');
    if (file && preview) { preview.src = URL.createObjectURL(file); preview.hidden = false; }
});
