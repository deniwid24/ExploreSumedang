@props(['variant' => 'assistant', 'time' => null])

@php($isUser = $variant === 'user')

<article @class(['es-bino-message', 'es-bino-message--user' => $isUser])>
    @unless($isUser)
        <img class="es-bino-message__avatar" src="{{ asset('images/bino-ai/mascot.webp') }}" width="32" height="32" alt="">
    @endunless
    <div class="es-bino-message__body">
        <div class="es-bino-message__meta">
            <strong>{{ $isUser ? 'Anda' : 'Bino AI' }}</strong>
            @if($time)<time datetime="{{ $time }}">{{ $time }}</time>@endif
        </div>
        <div class="es-bino-message__bubble">{{ $slot }}</div>
        @isset($attachments){{ $attachments }}@endisset
    </div>
</article>
