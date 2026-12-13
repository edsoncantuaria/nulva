<a id="readme-top"></a>

<div align="center">

<img src="public/brand/mark-light.svg" alt="Marca do Nulva: ficha de cobrança com visto carimbado sobre quadrado verde-Pix" width="160">

# Nulva

**Cobrança Pix com QR e conferência para MEI e autônomo.**<br>
Gere a ficha, mostre o QR, confira se o valor que chegou é o valor que você pediu. Demonstração local: nenhum dinheiro real se move.

[Começar](#quickstart) · [O que é](#o-que-é) · [Instalar](#instalar) · [Testes](#como-testar) · [Licença](#licença)

**Idioma:** [English](README.md) · Português

[![CI](https://github.com/edsoncantuaria/nulva/actions/workflows/ci.yml/badge.svg)](https://github.com/edsoncantuaria/nulva/actions/workflows/ci.yml)
[![Licença: MIT](https://img.shields.io/badge/licen%C3%A7a-MIT-0E7A5F.svg)](LICENSE)
[![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20.svg)](https://laravel.com)

</div>

> [!IMPORTANT]
> **Demonstração. Nenhum dinheiro real.** O QR usa uma chave Pix fictícia (`nulva-demo-fixture-0000`). Nenhum banco, PSP ou conta é consultado. O "pagamento" só acontece por simulação (botão demo) ou por um aviso assinado que você mesmo envia. Não aponte um app bancário para este QR esperando mover dinheiro: não há conta recebedora por trás.

<p align="center">
  <img src="docs/assets/preview.gif" alt="Fluxo do Nulva: criar cobrança, ver o QR da ficha e confirmar o pagamento na conferência" width="760">
</p>

## Links rápidos

- [Começar em 30 s](#quickstart)
- [O que o Nulva faz](#o-que-faz)
- [O que o Nulva valida](#o-que-valida)
- [Capturas](#capturas)
- [Como testar (o mesmo comando do CI)](#como-testar)
- [Decisões](#decisões)
- [FAQ](#faq)

## O que é

Nulva é uma aplicação Laravel para cobrança Pix pontual de MEI e autônomo. Você cadastra uma cobrança (valor, descrição, pagador, vencimento), o sistema gera a ficha com QR Code e código copia-e-cola (BR Code EMV estático, CRC16 conferido) e um link público para o pagador. Quando um aviso de pagamento chega — por webhook assinado (HMAC-SHA256) ou por importação de extrato OFX/CSV — o Nulva compara o valor recebido com o valor esperado e registra o resultado: casou, valor diferente (fica pendente para você decidir) ou cobrança não encontrada.

A cobrança pode ser à vista ou parcelada (2 a 12 vezes), e o pagador pode pagar o valor inteiro, uma parcela ou só uma parte; cada pagamento é conferido e vira comprovante. O recorte é deliberado: cobrança pontual, com conferência honesta. Não é gateway, não é Open Finance, não emite nota fiscal e não automatiza régua de cobrança.

## O que não é

- Não recebe dinheiro de verdade, não fala com PSP/banco real e não consulta conta.
- Não é Open Finance: não conecta ao banco nem baixa extrato sozinho (você importa o arquivo).
- Não é caixa/PDV, não controla estoque, não faz venda mista (isso é outro produto da vitrine).
- Não envia lembretes automáticos nem faz cobrança recorrente.
- Não emite nota fiscal e não é consultoria contábil/fiscal.

## Quickstart

Requisitos: PHP 8.3+, Composer, Node 22+.

```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Saída esperada (última linha do servidor):

```text
INFO  Server running on [http://127.0.0.1:8000].  Press Ctrl+C to stop the server
```

Abra `http://127.0.0.1:8000`. Conta de demonstração criada pelo seed (só no seed/README, nunca exibida na tela): `demo@nulva.example` / `nulva-demo-2026`. Você também pode criar a sua em `/criar-conta`.

## Recursos

| Você pode verificar | Onde |
|---|---|
| Criar cobrança com valor em reais, vencimento e pré-visualização ao vivo | `/cobrancas/nova` |
| Ficha com QR, copia-e-cola (BR Code EMV + CRC16) e link público | `/cobrancas/{id}` e `/p/{token}` |
| Parcelar na criação (2 a 12x, vencimentos mensais, QR por parcela) | `/cobrancas/nova` |
| Pagar uma parcela ou "Pagar parte" (metade ou valor livre) com QR próprio; ver pago/falta | `/p/{token}` |
| Simular pagamento (valor exato, divergente ou por parcela) | seção recolhida na ficha (modo demo) |
| Chave Pix do lojista (CPF, CNPJ, e-mail, telefone ou aleatória) | `/configuracoes` |
| Conferir avisos e aceitar diferença de valor com confirmação | `/conferencia` |
| Importar extrato OFX/CSV com prévia e casamento sugerido | `/conferencia` → Importar extrato |
| Recibo HTML/PDF total, por parcela e comprovante de pagamento parcial; exportação CSV dos recebidos | `/p/{token}/recibo`, `/p/{token}/parcela/{n}/recibo`, `/recebidos.csv` |
| Conta: alterar dados/senha, apagar conta, renovar webhook | `/configuracoes` |

## O que faz

- **Nova cobrança** em janela modal (também aberta por `/cobrancas/nova`), com valor em reais (`1.250,50`), descrição, pagador e vencimento; prévia ao vivo da ficha recolhível.
- **Ficha de cobrança** com QR grande, código copia-e-cola (BR Code estático EMV com CRC16 conferido), andamento (criada, aguardando, paga) e link público para o pagador (`/p/{token}`).
- **Estados**: `aberta`, `parcial`, `paga`, `expirada`. Transições testadas: aberta → paga ou expirada, expirada ainda aceita pagamento tardio, paga é final e idempotente.
- **Parcelamento**: 2 a 12 parcelas; o valor é dividido em centavos e a sobra vai para a última parcela; vencimentos mensais a partir da data informada. Cada parcela tem `txid`, QR/copia-e-cola e estado próprios, e a baixa de uma parcela não mexe nas outras.
- **Pagamento parcial**: na ficha pública, "Pagar parte" gera um QR com `txid` próprio para metade ou valor livre (mínimo R$ 1,00, máximo o que falta). Os parciais se acumulam; a parcela (ou a cobrança) só vira paga quando a soma atinge o valor. Em toda tela aparece "Pago até agora / Falta".
- **Chave Pix do lojista**: em Configurações, com validação de formato. Sem chave, vale a chave fictícia de demonstração.
- **Aviso de pagamento** por webhook assinado (HMAC-SHA256 com carimbo de tempo) ou `POST /demo/pago` com token de demonstração. Reenviar o mesmo `event_id` não duplica nada.
- **Conferência**: cada aviso é comparado com a cobrança, parcela ou pagamento parcial. Resultados: casou, valor diferente (fica pendente até você aceitar, com modal de confirmação), cobrança já paga, sem cobrança correspondente. Aceitar uma diferença menor registra baixa parcial; nunca nulva.
- **Importar extrato** (OFX/CSV): envia o extrato do banco e o Nulva sugere o casamento com cobranças abertas (as "vendas"), com tolerância configurável de data (dias) e de valor (R$); nada é marcado como pago sem confirmação. A prévia traz o relatório da conciliação — conciliados sugeridos, só no banco, só nas vendas (cobranças abertas sem lançamento) e diferença total (créditos do extrato menos cobranças abertas) — com exportação em CSV. Marcações manuais por lançamento: aplicar, não é venda, ou dividir um crédito entre duas ou mais cobranças cuja soma feche o valor. Não envie extrato real com saldo/identificação em demonstração; use os arquivos de exemplo sintéticos. O relatório não substitui o contador.
- **Recibo** em HTML e em PDF (gerado no servidor), com aviso de demonstração: total, por parcela paga (`/p/{token}/parcela/{n}/recibo`) e comprovante de cada pagamento parcial. Recibo de parcela ou parcial ainda não paga responde 404. **Recebidos** por período com exportação CSV. **Duplicar** cobrança (mantém o parcelamento, com vencimentos novos a partir de +7 dias).
- **Conta**: alterar dados e senha, apagar a conta (com senha). Cabeçalhos de segurança; atrás de proxy, defina `TRUSTED_PROXIES`.

## O que valida

Validações de entrada e de regra de negócio (servidor como autoridade; mensagens em português). Cada linha tem teste automatizado.

| Validação | Onde | Teste |
|---|---|---|
| Valor da cobrança: obrigatório, formato BR (`1.250,50`), entre R$ 1,00 e R$ 999.999,99 | `app/Http/Controllers/ChargeController.php` + `app/Support/Money.php` | `tests/Feature/ChargeFlowTest.php` (`test_validation_rejects_bad_amount_and_past_due_date`), `tests/Unit/MoneyTest.php` |
| Vencimento: obrigatório, data, não pode ser anterior a hoje | `app/Http/Controllers/ChargeController.php` | `tests/Feature/ChargeFlowTest.php` (`test_validation_rejects_bad_amount_and_past_due_date`) |
| Descrição e pagador: obrigatórios, limites de tamanho (140/100) | `app/Http/Controllers/ChargeController.php` | `tests/Feature/ChargeFlowTest.php` (`test_create_charge_via_form_parses_brazilian_money`) |
| Transições de estado: aberta→paga/expirada, expirada aceita pagamento tardio, paga é final e idempotente | `app/Models/Charge.php` | `tests/Feature/ChargeStatusTest.php` |
| Webhook: assinatura HMAC-SHA256, tolerância de 5 min, rejeita assinatura/timestamp/token ausente ou inválido | `app/Http/Controllers/WebhookController.php` | `tests/Feature/WebhookTest.php` (`test_rejects_bad_signature_stale_timestamp_unknown_token_and_missing_header`) |
| Webhook: payload validado (event_id, txid, amount_cents, data) | `app/Http/Controllers/WebhookController.php` | `tests/Feature/WebhookTest.php` (`test_rejects_invalid_payload`) |
| Idempotência: mesmo `event_id` não duplica pagamento/efeito | `app/Services/Reconciler.php` | `tests/Feature/WebhookTest.php` (`test_replaying_the_same_event_is_idempotent`), `tests/Feature/StatementImportTest.php` (`test_reimporting_same_file_does_not_duplicate_or_remark`) |
| Valor do pagamento x esperado: divergência fica pendente até aceite explícito do dono | `app/Services/Reconciler.php` | `tests/Feature/WebhookTest.php` (`test_different_amount_stays_pending_until_the_owner_accepts`) |
| Extrato OFX/CSV: formato reconhecido, arquivo vazio, limite 2 MB e 2.000 lançamentos, encoding | `app/Services/Statement/OfxParser.php`, `CsvParser.php`, `StatementImportService.php` | `tests/Unit/OfxParserTest.php`, `tests/Unit/CsvParserTest.php`, `tests/Feature/StatementImportTest.php` (`test_invalid_file_shows_clear_error`, `test_empty_file_shows_clear_error`, `test_over_limit_lines_is_rejected`) |
| Autorização/IDOR: cobrança, evento e importação sempre no escopo do dono | controllers + consultas por `user_id` | `tests/Feature/ChargeFlowTest.php` (`test_user_cannot_see_or_change_someone_elses_charge`), `tests/Feature/StatementImportTest.php` (`test_idor_user_cannot_apply_to_other_users_charge`), `tests/Feature/WebhookTest.php` (`test_events_of_one_user_never_touch_another_users_charge`) |
| Conta: e-mail único, senha forte (mín. 8, letras e números), confirmação, senha atual para trocar/apagar | `app/Http/Controllers/AuthController.php`, `SettingsController.php` | `tests/Feature/AuthTest.php`, `tests/Feature/AccountAndExportTest.php` |
| Parcelamento: 2 a 12 parcelas, centavos na última, vencimentos mensais, `txid` por parcela | `app/Services/ChargeService.php` | `tests/Feature/InstallmentAndPartialPaymentTest.php` (`test_create_installment_charge_splits_cents_with_remainder_on_last_and_monthly_due_dates`, `test_create_installment_rejects_invalid_count_or_too_small_amount`) |
| Baixa por parcela idempotente; cobrança só fecha com todas as parcelas pagas | `app/Services/Reconciler.php` | `tests/Feature/InstallmentAndPartialPaymentTest.php` (`test_pay_installment_by_txid_is_idempotent_and_only_quits_charge_when_all_paid`) |
| Pagamento parcial acumula e fecha pela soma; recibo da parcela é 404 até a baixa completa | `app/Services/ChargeService.php`, `Reconciler.php`, `PublicChargeController.php` | `tests/Feature/InstallmentAndPartialPaymentTest.php` (`test_partial_payments_accumulate_and_quit_when_sum_reaches_total`, `test_installment_divergent_payment_goes_to_reconciliation_and_accept_partial_does_not_quit`) |
| Duplicar preserva o parcelamento | `app/Http/Controllers/ChargeController.php` | `tests/Feature/InstallmentAndPartialPaymentTest.php` (`test_duplicate_preserves_installments_count_with_new_due_dates`) |
| Chave Pix do lojista: CPF/CNPJ (dígitos verificadores), e-mail, telefone e aleatória | `app/Support/PixKey.php` | `tests/Unit/PixKeyTest.php`, `tests/Feature/InstallmentAndPartialPaymentTest.php` (`test_merchant_pix_key_is_validated_and_used_in_new_charges`) |
| BR Code Pix: CRC16 confere e payload adulterado falha | `app/Support/PixBrCode.php` | `tests/Unit/PixBrCodeTest.php` |

## Capturas

Capturas por superfície (geradas por `npm run screenshots` a partir do app real, com dados de demonstração). Fluxo completo no GIF do topo.

| Superfície | Captura |
|---|---|
| Landing (venda) | ![Landing](docs/screenshots/landing.png) |
| Lista de cobranças | ![Cobranças](docs/screenshots/cobrancas.png) |
| Nova cobrança | ![Nova cobrança](docs/screenshots/nova-cobranca.png) |
| Nova cobrança parcelada | ![Nova cobrança parcelada](docs/screenshots/nova-cobranca-parcelada.png) |
| Ficha / QR | ![Ficha da cobrança](docs/screenshots/ficha.png) |
| Conferência | ![Conferência](docs/screenshots/conferencia.png) |
| Importar extrato | ![Importar extrato](docs/screenshots/importar-extrato.png) |
| Ficha do dono com parcelas | ![Ficha parcelada](docs/screenshots/ficha-parcelada.png) |
| Ficha pública: pagar parte | ![Pagamento parcial](docs/screenshots/ficha-publica-parcial.png) |
| Ficha pública: parcelas e resto a pagar | ![Parcelas](docs/screenshots/ficha-publica-parcelas.png) |
| Recibo público | ![Recibo](docs/screenshots/recibo.png) |
| Recibo por parcela | ![Recibo da parcela](docs/screenshots/recibo-parcela.png) |

## Requisitos

- PHP 8.3+ (testado com PHP 8.5)
- Composer
- Node 22+ e npm (para build dos assets e e2e)
- SQLite (padrão) — sem serviço externo obrigatório

## Instalar

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
```

## Rodar a partir do código-fonte

```bash
php artisan serve
# em outro terminal, para assets com hot reload:
npm run dev
```

O comando `composer run dev` sobe servidor, fila, logs e Vite juntos (requer `npx concurrently`).

## Como testar

O mesmo comando do CI (PHP):

```bash
composer run check
```

Ele roda, em ordem: `pint --test` (estilo), `phpstan analyse` (Larastan nível 5) e `php artisan test` (PHPUnit). Saída esperada (resumo real, 2026-12-08, ambiente desta máquina):

```text
{"tool":"pint","result":"passed"}
{"tool":"phpstan","result":"passed","errors":0}
Tests:  101 passed (446 assertions)
```

Checks de frontend e e2e:

```bash
npm run check        # tokens WCAG AA + consistência de textos
npx playwright test   # 13 e2e (desktop e mobile, axe + fluxos, inclui parcelamento e pagamento parcial)
```

## Decisões

| Pasta/arquivo | Por quê |
|---|---|
| `app/Http/Controllers/` | Controllers finos: HTTP in/out, validação inline simples; delegam regra para serviços |
| `app/Services/` | Regra de negócio (criação de cobrança, reconciliação, importação de extrato) |
| `app/Services/Statement/` | Parsers OFX/CSV, matcher e aplicação do extrato isolados e testados por unidade |
| `app/Support/` | Utilitários puros (dinheiro BR, BR Code Pix/CRC16) sem estado |
| `app/Models/` | Eloquent + transições de estado da cobrança (`Charge`) |
| `resources/views/` | Blade + Alpine.js; landing de venda em `landing.blade.php` |
| `design/tokens.json` | Fonte de verdade dos tokens; `npm run tokens` gera CSS e valida contraste |
| `docs/` | Decisões, revisão, identidade, capturas |
| `e2e/` | Playwright (fluxos + acessibilidade com axe) |

Por que X e não Y: Laravel+Blade (produto server-rendered, simples de rodar) em vez de SPA separada; SQLite por padrão (zero infra); BR Code estático com chave fictícia (demonstração honesta, sem PSP); assinatura HMAC no webhook (verificável sem depender de provedor).

## i18n

Produto voltado ao Brasil: interface e mensagens em **português (pt-BR)**. O README existe em inglês (resumo) e português (completo). Não há troca de idioma na UI nesta versão.

## FAQ

**O Nulva recebe o dinheiro por mim?** Não. O Pix cairia direto na sua conta; aqui a chave é fictícia e nada se move de verdade.

**De onde vem o aviso de pagamento?** De um webhook assinado (HMAC-SHA256) que seu banco/PSP enviaria, ou da importação de um extrato OFX/CSV. Na demo também há um botão de simulação.

**E se o cliente pagar um valor diferente?** A cobrança não vira paga sozinha. O aviso fica na Conferência como "valor diferente" e você decide se aceita.

**Dá para usar com dinheiro de verdade?** Não nesta versão de demonstração. A chave Pix é fictícia e não há integração com PSP.

**O extrato é enviado para algum servidor?** Não: o arquivo é lido para montar a prévia e não é guardado.

## Limitações

- Pix é BR Code **estático**; sem chave do lojista em Configurações vale uma **chave fictícia de demonstração** (com chave própria o QR usa a sua, mas o recebimento continua só por simulação, webhook ou extrato); o recebimento só existe por simulação, webhook enviado por você ou importação de extrato.
- O `txid` no BR Code estático é decorativo para bancos reais; aqui ele só liga o aviso à cobrança.
- Importação de extrato: não é Open Finance, não conecta ao banco. Formatos: OFX 1.x/2.x e CSV (`;` ou `,`). Limite de 2 MB e 2.000 lançamentos. Tolerância de valor só sugere o casamento; aplicar valor diferente continua pedindo a sua decisão na conferência.
- Sem deploy automático neste repositório.

## Contribuindo

Veja [CONTRIBUTING.md](CONTRIBUTING.md). Resumo: clone, rode, abra PR — sem pedir permissão antes.

## Licença

MIT. Veja [LICENSE](LICENSE).

## Privacidade

Aplicação local/demonstração. Não coleta telemetria. Dados ficam no seu banco SQLite. Veja [SECURITY.md](SECURITY.md) para reporte de vulnerabilidades.

---

Autor: [Edson Cantuária](https://edsondev.com.br)
