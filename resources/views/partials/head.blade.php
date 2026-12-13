<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0E7A5F">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/brand/apple-touch-icon.png">
<link rel="manifest" href="/manifest.webmanifest">
<meta property="og:type" content="website">
<meta property="og:title" content="@yield('og_title', 'Nulva · Cobrança Pix com QR e conferência')">
<meta property="og:description" content="Gere a cobrança Pix, mostre o QR e confira o pagamento. Para MEI e autônomo. Demonstração: nenhum dinheiro real.">
<meta property="og:image" content="{{ url('/brand/og.png') }}">
<meta name="description" content="@yield('meta_description', 'Gere a cobrança Pix, mostre o QR e confira o pagamento. Para MEI e autônomo. Demonstração: nenhum dinheiro real.')">
<link rel="canonical" href="@yield('canonical', url()->current())">
@vite(['resources/css/app.css', 'resources/js/app.js'])
