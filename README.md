<a id="readme-top"></a>

<div align="center">

<img src="public/brand/mark-light.svg" alt="Nulva mark: a payment slip with a stamped check on a Pix-green square" width="160">

# Nulva

**Pix billing with QR code and reconciliation for Brazilian freelancers (MEI).**<br>
Create the charge, show the QR, confirm the amount that arrived matches what you asked for. Local demo: no real money moves.

[Quickstart](#quickstart) · [What it is](#what-it-is) · [How to test](#how-to-test) · [License](#license)

**Language:** English · [Português](README.pt-BR.md)

[![CI](https://github.com/edsoncantuaria/nulva/actions/workflows/ci.yml/badge.svg)](https://github.com/edsoncantuaria/nulva/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-0E7A5F.svg)](LICENSE)

</div>

> [!IMPORTANT]
> **Demo only. No real money.** The QR uses a fictional Pix key (`nulva-demo-fixture-0000`) unless you set your own under Settings. No bank, PSP, or account is contacted. "Payments" only happen through a demo button or a signed webhook you send yourself.

## What it is

Nulva is a Laravel app for one-off Pix charges, paid in full, per installment (2 to 12) or in part. It generates a charge slip with a static EMV BR Code (CRC16-checked) and a public link for the payer. Each installment and each partial payment gets its own QR and `txid`, a per-installment or per-payment receipt (HTML + PDF), and a visible paid/remaining balance. Incoming payment notices (HMAC-signed webhook or OFX/CSV statement import) are reconciled against the expected amount: matched, amount mismatch (held for your decision), or unknown. Statement import accepts configurable date/amount tolerance, shows a reconciliation report (matched, bank-only, sales-only open charges, total difference) with CSV export, and manual per-line markings (apply, not a sale, or split one credit across charges that sum to it).

What it is not: not a PSP/bank integration, not Open Finance, not a POS, not recurring billing, not an invoicing/tax tool. Full details in [README.pt-BR.md](README.pt-BR.md).

## Quickstart

Requirements: PHP 8.3+, Composer, Node 22+.

```bash
composer install
npm ci && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Expected output (server last line):

```text
INFO  Server running on [http://127.0.0.1:8000].  Press Ctrl+C to stop the server
```

Open `http://127.0.0.1:8000`. Demo account created by the seed (seed/README only, never shown in the UI): `demo@nulva.example` / `nulva-demo-2026`.

## What it validates

Input/business-rule validations covered by automated tests: charge amount (BRL format, min/max), due date (not in past), required fields/lengths, charge state transitions (open→partial→paid/expired, paid is final, idempotent), installment split and per-installment settlement, partial payments accumulating to full, merchant Pix key formats, signed webhook (HMAC+timestamp, invalid/missing signature/token/payload), payment amount vs expected (mismatch held for decision), OFX/CSV import (format, empty, size/line limits, encoding, duplicate import), and owner-scope/IDOR. Full table: [README.pt-BR.md](README.pt-BR.md#o-que-valida).

## How to test

Same command as CI:

```bash
composer run check
```

Runs `pint --test`, `phpstan analyse` (Larastan level 5) and `php artisan test`. Real output (2026-12-08): `Tests: 101 passed (446 assertions)`; 13 Playwright e2e specs.

## License

MIT. See [LICENSE](LICENSE). Author: [Edson Cantuária](https://edsondev.com.br).
