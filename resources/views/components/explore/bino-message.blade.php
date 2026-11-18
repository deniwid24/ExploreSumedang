@props(['variant', 'timestamp'])

<article @class(['bino-message', 'bino-message-'.$variant]) aria-label="{{ $variant === 'user' ? 'Pesan pengguna' : 'Pesan Bino AI' }}">
    @if($variant !== 'user')
        <img class="bino-message-avatar" src="{{ asset('images/bino-ai/mascot.webp') }}" width="32" height="32" alt="">
    @endif

    <div class="bino-message-content">
        <div class="bino-bubble">{{ $slot }}</div>
        <p class="bino-timestamp">{{ $timestamp }}</p>
    </div>
</article>
