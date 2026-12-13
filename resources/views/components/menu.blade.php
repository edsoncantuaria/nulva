@props(['label' => 'Mais ações'])
<div class="relative" x-data="actionMenu" @click.outside="close()" @keydown.escape.window="open && close(true)">
    <button type="button" x-ref="trigger" @click="toggle()" aria-haspopup="menu" :aria-expanded="open" aria-label="{{ $label }}" class="btn btn-outline h-9 min-h-0 px-2.5">@include('partials.icon', ['name' => 'more', 'class' => 'size-5'])</button>
    <div x-ref="panel" x-show="open" x-cloak role="menu" aria-label="{{ $label }}" class="menu-panel" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.tab="close()">
        {{ $slot }}
    </div>
</div>
