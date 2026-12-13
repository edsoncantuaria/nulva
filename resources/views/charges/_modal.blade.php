{{-- Modal de nova cobrança. Abre pelo botão "Nova cobrança", por /cobrancas/nova (?nova=1) ou quando a validação volta com erro. --}}
@php
    $chargeErrors = $errors->hasAny(['amount', 'description', 'payer_name', 'payer_contact', 'due_on', 'payment_mode', 'installments_count']);
@endphp
<div x-data="chargeModal(@js($chargeErrors || request()->boolean('nova')))" @open-charge-modal.window="show()" @keydown.escape.window="open && hide()">
    <div x-show="open" x-cloak class="modal-backdrop" @click.self="hide()">
        <div role="dialog" aria-modal="true" aria-labelledby="nova-cobranca-titulo" id="nova-cobranca-modal" class="modal-card" @keydown.tab="trap($event)"
             x-data="newCharge({ amount: @js(old('amount')), description: @js(old('description')), payer: @js(old('payer_name')), due: @js(old('due_on', now()->toDateString())), mode: @js(old('payment_mode', 'avista')), installments: @js((int) old('installments_count', 3)) })">
            <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3">
                <h2 id="nova-cobranca-titulo" class="page-title">Nova cobrança</h2>
                <button type="button" class="btn btn-outline h-9 min-h-0 px-2.5" @click="hide()" aria-label="Fechar">@include('partials.icon', ['name' => 'close', 'class' => 'size-4'])</button>
            </div>
            <form method="POST" action="{{ route('charges.store') }}" class="space-y-5 p-5">@csrf
        <div>
            <label for="amount" class="label">Valor da cobrança</label>
            <div class="flex items-baseline gap-2 border-b-2 border-primary pb-1">
                <span class="text-xl font-semibold text-muted-foreground" aria-hidden="true">R$</span>
                <input id="amount" name="amount" x-model="amount" inputmode="decimal" autocomplete="off" required placeholder="0,00" class="money w-full bg-transparent text-3xl placeholder:text-input focus:outline-none" aria-describedby="amount-help">
            </div>
            <p id="amount-help" class="mt-1.5 text-sm text-muted-foreground">De R$ 1,00 a R$ 999.999,99.</p>
            @error('amount')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <span class="label">Forma de pagamento</span>
            <input type="hidden" name="payment_mode" :value="mode">
            <div class="inline-flex gap-0.5 rounded-sm bg-muted p-1" role="group" aria-label="Forma de pagamento">
                <button type="button" @click="mode = 'avista'" :aria-pressed="mode === 'avista'"
                        class="min-h-11 rounded-sm px-4 text-sm font-semibold transition-colors"
                        :class="mode === 'avista' ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'">À vista</button>
                <button type="button" @click="mode = 'parcelado'" :aria-pressed="mode === 'parcelado'"
                        class="min-h-11 rounded-sm px-4 text-sm font-semibold transition-colors"
                        :class="mode === 'parcelado' ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'">Parcelado</button>
            </div>
            <div x-show="mode === 'parcelado'" x-cloak class="mt-4 flex flex-wrap items-center gap-3">
                <div>
                    <label for="installments_count" class="label">Número de parcelas</label>
                    <select id="installments_count" name="installments_count" x-model.number="installments" class="field h-11 w-36">
                        @for ($i = 2; $i <= 12; $i++)
                            <option value="{{ $i }}">{{ $i }}x</option>
                        @endfor
                    </select>
                </div>
                <p class="mt-5 text-sm text-muted-foreground" x-show="cents >= installments * 100" x-text="installmentSummary + ' · vencimentos mensais'"></p>
            </div>
            @error('installments_count')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="description" class="label">Descrição</label>
            <input id="description" name="description" x-model="description" required maxlength="140" placeholder="Ex.: Consultoria de 1 hora" class="field">
            @error('description')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="payer_name" class="label">Nome do pagador</label>
            <input id="payer_name" name="payer_name" x-model="payer" required maxlength="100" placeholder="Nome completo ou razão social" class="field">
            @error('payer_name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="payer_contact" class="label">E-mail ou WhatsApp do pagador <span class="font-normal text-muted-foreground">(opcional)</span></label>
            <input id="payer_contact" name="payer_contact" value="{{ old('payer_contact') }}" maxlength="120" class="field">
        </div>
        <div>
            <label for="due_on" class="label" x-text="mode === 'parcelado' ? 'Vencimento da 1ª parcela' : 'Vencimento'">Vencimento</label>
            <div class="flex flex-wrap items-center gap-2">
                <input id="due_on" name="due_on" type="date" x-model="due" min="{{ now()->toDateString() }}" required class="field h-11 w-auto">
                <button type="button" class="btn btn-outline h-11 rounded-sm" @click="setDays(0)">Hoje</button>
                <button type="button" class="btn btn-outline h-11 rounded-sm" @click="setDays(1)">Amanhã</button>
                <button type="button" class="btn btn-outline h-11 rounded-sm" @click="setDays(7)">7 dias</button>
            </div>
            @error('due_on')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        
                <div class="border-t border-border pt-3">
                    <button type="button" @click="preview = !preview" :aria-expanded="preview" aria-controls="previa-ao-vivo" class="flex w-full items-center justify-between text-sm font-semibold hover:text-primary">
                        <span>Prévia ao vivo</span>
                        <span class="font-mono text-xs text-muted-foreground" x-text="preview ? 'Recolher' : 'Ver como o pagador vai ver'">Ver como o pagador vai ver</span>
                    </button>
                    <div id="previa-ao-vivo" x-show="preview" x-cloak class="mt-3">
                        <div class="rounded-md border border-border bg-sheet p-4">
            <div class="flex items-center justify-between gap-2">
                <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Valor a pagar</p>
                <span class="badge badge-open"><span class="dot" aria-hidden="true"></span>Aguardando pagamento</span>
            </div>
            <p class="money mt-2 text-3xl" x-text="money">R$ 0,00</p>
            <p class="mt-1 font-mono text-xs text-primary" x-show="mode === 'parcelado'" x-cloak x-text="installmentSummary"></p>
            <dl class="mt-4 space-y-2 border-t border-border pt-4 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Descrição</dt><dd class="text-right font-semibold" x-text="description || 'Descrição da cobrança'"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Pagador</dt><dd class="text-right font-semibold" x-text="payer || 'Nome do pagador'"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground" x-text="mode === 'parcelado' ? '1º vencimento' : 'Vencimento'">Vencimento</dt><dd class="text-right font-semibold" x-text="dueLabel"></dd></div>
            </dl>
            <div x-show="mode === 'parcelado'" x-cloak class="mt-4 border-t border-border pt-3">
                <p class="font-mono text-[11px] font-bold uppercase tracking-wider text-muted-foreground">Parcelas</p>
                <ul class="mt-2 max-h-40 space-y-1.5 overflow-y-auto text-xs">
                    <template x-for="item in installmentList" :key="item.number">
                        <li class="flex items-center justify-between gap-2">
                            <span class="text-muted-foreground" x-text="item.number + '/' + installmentList.length + ' · ' + item.due"></span>
                            <span class="font-mono font-bold" x-text="formatCents(item.cents)"></span>
                        </li>
                    </template>
                </ul>
            </div>
            <div class="mx-auto mt-5 w-40 opacity-30" aria-hidden="true">{!! \App\Support\PixBrCode::toSvg(trim(file_get_contents(base_path('fixtures/pix-payload-demo.txt')))) !!}</div>
            <p class="mt-2 text-center text-xs text-muted-foreground">QR de demonstração; o real é gerado ao salvar.</p>
        </div>
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="btn btn-outline" @click="hide()">Cancelar</button>
                    <button class="btn btn-primary">Gerar ficha</button>
                </div>
            </form>
        </div>
    </div>
</div>
