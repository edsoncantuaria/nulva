@php
    $paths = [
        'receipt' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6M9 12h6',
        'cash' => 'M3 7h18v10H3V7Zm9 7.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM6 10v4m12-4v4',
        'check' => 'M4 5h16v14H4V5Zm4 7 3 3 5-6',
        'cog' => 'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm7.4-2.6 1.6 1.2-1.6 2.8-1.9-.7a7 7 0 0 1-1.7 1l-.3 2h-3.2l-.3-2a7 7 0 0 1-1.7-1l-1.9.7L6.8 14l1.6-1.2a7 7 0 0 1 0-2L6.8 9.6l1.6-2.8 1.9.7a7 7 0 0 1 1.7-1l.3-2h3.2l.3 2a7 7 0 0 1 1.7 1l1.9-.7L21 9.6l-1.6 1.2a7 7 0 0 1 0 2Z',
        'plus' => 'M12 5v14M5 12h14',
        'copy' => 'M9 9h10v11H9V9Zm-4 6V4h10',
        'info' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-10v6m0-9v.01',
        'share' => 'M8 12 16 7m-8 5 8 5M6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm12-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm0 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        'print' => 'M7 9V3h10v6M7 17H4v-8h16v8h-3m-10-3h10v7H7v-7Z',
        'search' => 'm21 21-4.3-4.3M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z',
        'bolt' => 'M13 3 5 13h6l-1 8 8-10h-6l1-8Z',
        'out' => 'M10 4H5v16h5m5-4 4-4-4-4m4 4H9',
        'trash' => 'M5 7h14M10 7V4h4v3m-7 0 1 13h8l1-13',
        'download' => 'M12 4v11m0 0-4-4m4 4 4-4M5 20h14',
        'upload' => 'M12 15V4m0 0-4 4m4-4 4 4M5 20h14',
        'more' => 'M6 12.5a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1Zm6 0a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1Zm6 0a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1Z',
        'tick' => 'm5 12.5 4.5 4.5L19 7.5',
        'close' => 'M6 6l12 12M18 6 6 18',
        'link' => 'M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1',
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes ?? '' }} class="{{ $class ?? 'size-5' }}"><path d="{{ $paths[$name] ?? '' }}"/></svg>
