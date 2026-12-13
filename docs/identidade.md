# Identidade: Campo Pix

Produto de cobrança Pix. O verde-Pix saturado `#0E7A5F`, chapado, é o **campo**: fundo da
landing, do login e das páginas públicas, menu e cabeçalho do app. Por cima dele fica a
**ficha** de cobrança, clara e sóbria, com régua escura no topo. Picote separa os campos da
ficha e o carimbo marca o que foi quitado.

## Tokens (`design/tokens.json` → `npm run tokens`)

| Uso | Token | Valor |
|---|---|---|
| Campo | `background` | `#0E7A5F` |
| Menu, cabeçalho, barra inferior | `field-deep` | `#0A5C47` |
| Texto sobre o campo | `field-ink` / `field-muted` | `#FFFFFF` / `#E6F6EE` |
| Folha das telas internas | `sheet` | `#F3F2E9` |
| Ficha | `card` | `#FFFFFF` |
| Texto | `foreground` / `muted-foreground` | `#12251E` / `#46594F` |
| Bordas | `border` / `input` | `#CFD3C6` / `#74847A` |
| Quitado | `success` / `success-soft` | `#0A4A3A` / `#DCEEE5` |
| Pendente | `waiting-text` / `waiting-line` / `waiting-soft` | `#7A4300` / `#B26A00` / `#FBF0D9` |
| Vencido | `destructive` / `destructive-soft` | `#A1241D` / `#F8E1DD` |

Raios: 6, 8 e 10 px (pílula só na barra de progresso). O script confere os pares de texto em
4,5:1 e bordas de campo e traço do pendente em 3:1; a build falha se algum cair.
O PDF do recibo (`resources/views/pdf/recibo.blade.php`) repete os valores porque o dompdf
não lê variáveis CSS. Somente tema claro.

## Estados (sempre ícone + rótulo)

| Estado | Forma |
|---|---|
| Quitado / paga | selo cheio verde-escuro com visto |
| Aguardando | ficha vazada, traço tracejado âmbar, relógio |
| Parcialmente paga | contorno verde, círculo meio preenchido |
| Vencida | selo vermelho riscado, xis |
| Sem cobrança correspondente (conferência) | contorno vermelho, exclamação, sem risco |

## Tipografia
- **Space Grotesk** (display): títulos, valores e marca.
- **Inter** (corpo e UI).
- **JetBrains Mono**: códigos `NV-`, `txid` e rótulos curtos.

## Logo
Ficha com picote e visto carimbado sobre quadrado verde. Variantes clara, escura e mono,
favicon, ícones PWA (192, 512, maskable), apple-touch e OG, gerados por `npm run logo`
(`scripts/gen-logo.mjs`). Não usa o logotipo oficial do Pix nem de bancos.

## Movimento
Uma assinatura: o carimbo "Quitado" encosta na ficha (só `transform` e `opacity`, sem
quique). Na landing ele é aplicado quando a ficha chega ao fim e sai quando ela deixa de
estar em foco (reversível); no app, quando a tela mostra um pagamento confirmado. Com
`prefers-reduced-motion`, o estado final aparece parado.

## Landing
Mesa verde-Pix pontilhada como campo dominante; nada de papel claro de fundo. A peça
central é a **pilha de fichas**: quatro abas de papel atrás da ficha monumental são a
navegação (01 Emitir → 02 QR Pix → 03 Conferir → 04 Baixar), com painel único por vez,
setas de teclado e barra de passagem ("Ficha 02 de 04"). O QR é o objeto central do
painel 02, rotulado como demonstração (chave fictícia). Detalhes técnicos vivem em
popovers ⓘ (fecham com Esc e clique fora). Um CTA com verbo + objeto ("Criar cobrança
Pix"), pouco texto, e o carimbo "Quitado" assenta no fechamento da pilha. Provas em lista
ligada a testes, limites claros e FAQ direto sobre o campo.

## Selo no app logado
Cabeçalho e menu do app usam a barra verde-profundo (`field-deep`) com o selo **DEMO**
(ficha tracejada com carimbo), assinatura do produto no app autenticado. O restante da
tela interna continua folha clara (`sheet`).

## Nome
**Nulva** substitui o nome anterior (ver `CHANGELOG.md`). É o nome usado em todas as
superfícies, em português e inglês.
