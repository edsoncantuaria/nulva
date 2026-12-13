import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

const SEED = { email: 'demo@nulva.example', password: 'nulva-demo-2026' };

async function login(page: Page) {
    await page.goto('/entrar');
    await page.getByLabel('E-mail').fill(SEED.email);
    await page.getByLabel('Senha').fill(SEED.password);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/cobrancas$/);
}

async function axe(page: Page, label: string) {
    await page.waitForTimeout(300);
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const serious = result.violations.filter((v) => ['serious', 'critical'].includes(v.impact ?? ''));
    expect(serious, `${label}: ${JSON.stringify(serious.map((v) => [v.id, v.nodes.map((n) => n.target)]))}`).toEqual([]);
}

test('parcelamento, pagamento de parcela, pagamento parcial (metade), resto e recibo por parcela', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page);

    // 1. Criar cobrança parcelada em 3x
    await page.goto('/cobrancas/nova');
    await expect(page.getByRole('dialog', { name: 'Nova cobrança' })).toBeVisible();
    await page.getByLabel('Valor da cobrança').fill('300,00');
    await page.getByRole('button', { name: 'Parcelado' }).click();
    await page.getByRole('button', { name: /Número de parcelas/ }).click();
    await page.getByRole('option', { name: '3x' }).click();
    await expect(page.getByText('3x de R$ 100,00').first()).toBeVisible();
    await page.getByLabel('Descrição', { exact: true }).fill('Projeto parcelado E2E');
    await page.getByLabel('Nome do pagador').fill('Beatriz Rocha');
    await page.getByRole('button', { name: 'Gerar ficha' }).click();

    await expect(page).toHaveURL(/\/cobrancas\/\d+$/);
    await expect(page.getByRole('heading', { name: 'Parcelas' })).toBeVisible();
    await expect(page.getByText('0/3 pagas')).toBeVisible();
    await axe(page, 'dono-parcelada');

    // Extrai o link público da ficha a partir do link de compartilhamento por WhatsApp
    await page.getByRole('button', { name: 'Mais ações da cobrança' }).click();
    const wa = await page.getByRole('menuitem', { name: 'Compartilhar por WhatsApp' }).getAttribute('href');
    const publicPath = decodeURIComponent(wa ?? '').match(/\/p\/[A-Za-z0-9]+/)?.[0] ?? null;
    expect(publicPath).toBeTruthy();

    // 2. Abre a ficha pública e paga a 1ª parcela
    await page.goto(publicPath!);
    await expect(page.getByRole('heading', { name: 'Escolha a parcela' })).toBeVisible();
    await expect(page.getByText('Parcela 1/3').first()).toBeVisible();
    await axe(page, 'publica-parcelada');

    await page.getByRole('button', { name: /Simular pagamento deste QR/ }).click();
    await expect(page.getByText('1/3 pagas')).toBeVisible();
    await expect(page.getByText('Parcialmente paga').first()).toBeVisible();
    await expect(page.getByText(/Pago R\$ 100,00 de R\$ 300,00/)).toBeVisible();
    await expect(page.getByText(/Falta R\$ 200,00/)).toBeVisible();

    // 3. Abre recibo da 1ª parcela
    await page.getByRole('link', { name: /Parcela 1\/3/ }).click();
    await expect(page.getByText('Parcela quitada')).toBeVisible();
    await page.getByRole('link', { name: 'Ver recibo da parcela' }).click();
    await expect(page.getByText(/Recibo da parcela 1\/3/)).toBeVisible();
    await expect(page.getByText('R$ 100,00').first()).toBeVisible();
    await axe(page, 'recibo-parcela');

    // 4. Volta à ficha pública, escolhe parcela 2 e paga metade (R$ 50,00)
    await page.goto(`${publicPath!}?parcela=2`);
    await page.getByRole('button', { name: /Pagar parte/ }).click();
    await page.getByRole('button', { name: /Metade \(R\$ 50,00\)/ }).click();
    await page.getByRole('button', { name: 'Gerar QR para este valor' }).click();
    await expect(page.getByText('Pagamento parcial').first()).toBeVisible();
    await page.getByRole('button', { name: /Simular pagamento deste QR \(R\$ 50,00\)/ }).click();

    await expect(page.getByText(/Pago R\$ 150,00 de R\$ 300,00/)).toBeVisible();
    await expect(page.getByText(/Falta R\$ 150,00/)).toBeVisible();

    // 5. Checa responsividade (360, 768, 1440) sem overflow e axe
    for (const [w, h] of [[360, 740], [768, 1024], [1440, 900]] as const) {
        await page.setViewportSize({ width: w, height: h });
        await page.goto(publicPath!);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `publica overflow ${w}px`).toBeLessThanOrEqual(1);
        await axe(page, `publica-${w}`);
    }
});
