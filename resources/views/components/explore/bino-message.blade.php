@props(['variant' => 'assistant'])

<article @class(['es-bino-message', 'es-bino-message--user' => $variant === 'user']) aria-label="{{ $variant === 'user' ? 'Pesan pengguna' : 'Pesan Bino AI' }}">
    @if($variant !== 'user')
        <img class="es-bino-message__avatar" src="{{ asset('images/bino-ai/mascot.webp') }}" width="36" height="36" alt="">
    @endif
    <div class="es-bino-message__bubble">{{ $slot }}</div>
</article>
