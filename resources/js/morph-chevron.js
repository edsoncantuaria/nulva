import { createMorph } from "morphicons/dom";

// Chevron de estado (fechado/aberto) com morph de mola; respeita o reduced-motion do sistema.
// O estado vem do aria-expanded do botão dono do ícone, então funciona com Alpine e JS puro.
const DOWN = "M6 9l6 6 6-6";
const UP = "M6 15l6-6 6 6";

function wire(path) {
    if (path.dataset.morphReady) return;
    const btn = path.closest("[aria-expanded]");
    if (!btn) return;
    path.dataset.morphReady = "1";
    const down = path.dataset.morphDown || DOWN;
    const up = path.dataset.morphUp || UP;
    const morph = createMorph(path, btn.getAttribute("aria-expanded") === "true" ? up : down, {
        reducedMotion: "user",
        strokeWidth: Number(path.getAttribute("stroke-width")) || 2,
    });
    new MutationObserver(() => {
        morph.morphTo(btn.getAttribute("aria-expanded") === "true" ? up : down);
    }).observe(btn, { attributes: true, attributeFilter: ["aria-expanded"] });
}

export function initMorphChevrons() {
    const scan = () => document.querySelectorAll("path[data-morph-chev]").forEach(wire);
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", scan);
    else scan();
    new MutationObserver(scan).observe(document.documentElement, { childList: true, subtree: true });
}
