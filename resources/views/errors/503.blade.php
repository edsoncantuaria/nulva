@include('errors._page', [
    'code' => '503', 'tone' => 'danger', 'title' => 'Manutenção rápida', 'text' => 'O Nulva está em manutenção rápida. Tente de novo em alguns minutos.',
    'href' => url('/'), 'action' => 'Voltar ao início', 'retry' => true,
])
