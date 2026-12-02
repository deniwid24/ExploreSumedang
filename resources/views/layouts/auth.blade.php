@php($screen = trim($__env->yieldContent('auth-screen')))

<x-explore.v2-shell :title="trim($__env->yieldContent('title', 'Akun'))" theme="auth" :local-fonts="$screen !== ''">
    @if($screen !== '')
        <div class="es-auth-page es-auth-page--{{ $screen }}">
            <x-explore.auth-header :screen="$screen" />
            <main id="konten" tabindex="-1" aria-labelledby="es-auth-title">
                @yield('content')
            </main>
        </div>
    @else
    <header class="es-auth-header es-container">
        @hasSection('back-url')
            <a class="es-button es-button--secondary es-button--icon" href="{{ trim($__env->yieldContent('back-url')) }}" aria-label="{{ trim($__env->yieldContent('back-label', 'Kembali')) }}">
                <span aria-hidden="true">←</span>
            </a>
        @endif
        <x-explore.brand />
    </header>

    <main id="konten" tabindex="-1" class="es-auth-main @yield('auth-size')">
        <x-explore.card aria-labelledby="es-auth-title">
            <x-explore.heading :title="trim($__env->yieldContent('heading', $__env->yieldContent('title', 'Akun')))"
                :description="trim($__env->yieldContent('description'))" :level="1" id="es-auth-title" />
            <div class="es-auth-main__body">
                @yield('content')
            </div>
        </x-explore.card>
    </main>
    @endif
</x-explore.v2-shell>
