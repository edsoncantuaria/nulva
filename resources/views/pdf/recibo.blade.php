<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>{{ $receiptTitle }}</title>
<style>
    @page { margin: 28px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #12251E; font-size: 11px; }
    .box { border: 1px solid #E3E6EA; border-top: 4px solid #0B5C46; border-radius: 6px; }
    .topo { padding: 12px 16px; border-bottom: 2px dashed #E3E6EA; }
    .titulo { color: #0A4A3A; font-weight: bold; letter-spacing: 1px; font-size: 10px; }
    .topo span { float: right; color: #46594F; font-weight: normal; }
    .valor-l { text-align: center; margin-top: 22px; font-size: 9px; letter-spacing: 1px; color: #46594F; }
    .valor { text-align: center; font-size: 34px; font-weight: bold; margin: 4px 0 6px; }
    .quitado { text-align: center; color: #0A4A3A; font-size: 14px; font-weight: bold; letter-spacing: 3px; border: 4px double #0A4A3A; border-radius: 6px; width: 175px; margin: 10px auto 18px; padding: 7px 0; }
    table { width: 100%; border-collapse: collapse; margin: 14px 0 6px; }
    td { padding: 5px 16px; vertical-align: top; border-top: 1px solid #E7E6DA; }
    tr:first-child td { border-top: 0; }
    td.l { color: #46594F; width: 40%; }
    td.r { text-align: right; font-weight: bold; }
    .tx { font-family: 'DejaVu Sans Mono', monospace; font-size: 8px; word-break: break-all; }
    .nota { border-top: 1px solid #E3E6EA; padding: 10px 16px; font-size: 8px; color: #46594F; }
</style>
</head>
<body>
<div class="box">
    <div class="topo"><span class="titulo">RECIBO DE PAGAMENTO</span> <span>{{ $charge->code() }} · {{ strtolower($receiptSubtitle) }}</span></div>
    <div class="valor-l">VALOR RECEBIDO</div>
    <div class="valor">{{ \App\Support\Money::format((int) $receiptAmountCents) }}</div>
    <div class="quitado">{{ $receiptStamp }}</div>
    <table>
        <tr><td class="l">Recebedor</td><td class="r">{{ $charge->user->merchant_name }}</td></tr>
        <tr><td class="l">Pagador</td><td class="r">{{ $charge->payer_name }}</td></tr>
        <tr><td class="l">Referente a</td><td class="r" style="font-weight:normal">{{ $receiptDetail }}</td></tr>
        <tr><td class="l">{{ $receiptExpectedLabel }}</td><td class="r" style="font-weight:normal">{{ \App\Support\Money::format((int) $receiptExpectedCents) }}</td></tr>
        @if ($receiptRemainingCents > 0)
            <tr><td class="l">Saldo restante da cobrança</td><td class="r">{{ \App\Support\Money::format((int) $receiptRemainingCents) }}</td></tr>
        @endif
        <tr><td class="l">Pago em</td><td class="r" style="font-weight:normal">{{ $receiptPaidAt?->format('d/m/Y H:i') }}</td></tr>
        <tr><td class="l">Identificador (txid)</td><td class="r tx" style="font-weight:normal">{{ $receiptTxid }}</td></tr>
    </table>
    <div class="nota">Recibo de demonstração. Nenhum dinheiro real foi movimentado e este documento não tem valor fiscal.</div>
</div>
</body>
</html>
