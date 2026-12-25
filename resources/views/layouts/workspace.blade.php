@php($adminWorkspace = $workspaceTheme === 'admin')
@php($partnerWorkspace = $workspaceTheme === 'mitra')
@php($partnerHeader = trim($__env->yieldContent('partner-header', 'dashboard')))

<x-explore.v2-shell :title="$pageTitle ?? trim($__env->yieldContent('title', $workspaceName))" :theme="$workspaceTheme" :local-fonts="$adminWorkspace || $partnerWorkspace">
    <div class="es-workspace">
        <aside class="es-workspace__sidebar" @if($adminWorkspace) id="es-admin-sidebar" @endif>
            <div class="es-workspace__sticky" data-es-drawer-dock>
                <div class="es-workspace__menu" data-es-drawer-content>
                    <div class="es-workspace__brand">
                        @if($adminWorkspace)
                            <img class="es-admin-sidebar-logo" src="{{ asset('images/admin-v2/sidebar-logo.png') }}" width="72" height="36" alt="">
                            <span><strong>Explore Sumedang</strong><small>Portal Admin</small></span>
                        @else
                            <x-explore.brand />
                            <p>{{ $workspaceName }}</p>
                        @endif
                    </div>
                    <nav class="es-workspace__navigation" aria-label="Navigasi {{ $workspaceName }}">
                        @if($adminWorkspace)
                            <x-explore.admin-navigation />
                        @else
                            <x-explore.workspace-navigation :links="$workspaceLinks" :groups="$workspaceGroups" :icons="$workspaceIcons ?? []" />
                        @endif
                    </nav>
                    <div class="es-workspace__account">
                        @if($adminWorkspace)
                            <div class="es-admin-identity">
                                <span class="es-admin-avatar">
                                    @if(auth('web')->user()->profile_photo_path)
                                        <img src="{{ route('admin.settings.photo') }}" alt="">
                                    @else
                                        <x-explore.admin-icon name="profile" />
                                    @endif
                                </span>
                                <span><strong>{{ auth('web')->user()->name }}</strong><small>Administrator</small></span>
                            </div>
                        @endif
                        @if($partnerWorkspace)
                            @php($partner = auth('web')->user())
                            <div class="es-workspace__partner-identity">@if($partner?->profile_photo_path)<img src="{{ route('mitra.settings.photo') }}" alt="">@else<span class="es-workspace__partner-avatar-default"><x-explore.partner-icon name="account" /></span>@endif<span class="es-workspace__identity">{{ $partner?->name }}</span></div>
                        @endif
                        <x-explore.logout :admin="$adminWorkspace" />
                    </div>
                </div>
            </div>
        </aside>

        <div class="es-workspace__body">
            <header class="es-workspace__topbar" @if($partnerWorkspace) data-partner-header="{{ $partnerHeader }}" @endif>
                <div class="es-workspace__topbar-start">
                    @if($partnerWorkspace)
                        <div class="es-partner-topbar-trigger">
                            <x-explore.drawer-trigger id="es-main-drawer" :icon-src="asset('images/partner-v2/menu-'.($partnerHeader === 'profile' ? 'dashboard' : $partnerHeader).'.svg')" />
                        </div>
                    @else
                        <x-explore.drawer-trigger id="es-main-drawer" :icon-src="$adminWorkspace ? asset('images/admin-v2/menu.svg') : null" />
                    @endif
                    @if($adminWorkspace)
                        <a href="{{ route('admin.dashboard') }}" class="es-admin-topbar-logo" aria-label="Dashboard Admin">
                            <img src="{{ asset('images/admin-v2/top-logo.png') }}" width="72" height="36" alt="">
                        </a>
                    @elseif($partnerWorkspace && $partnerHeader === 'profile')
                        <a class="es-partner-back" href="{{ route('mitra.dashboard', isset($business) ? ['usaha' => $business->getKey()] : []) }}" aria-label="Kembali ke dashboard mitra">
                            <x-explore.partner-icon name="back" />
                        </a>
                        <h1>Kelola Profil Usaha</h1>
                    @elseif($partnerWorkspace)
                        <a class="es-partner-mobile-logo" href="{{ route('mitra.dashboard') }}">
                            <img src="{{ asset('images/partner-v2/'.($partnerHeader === 'dashboard' ? 'logo-dashboard.png' : 'logo-products.png')) }}" width="72" height="36" alt="Explore Sumedang">
                        </a>
                    @else
                        <x-explore.brand class="es-workspace__mobile-brand" />
                    @endif
                    @section('workspace-breadcrumb')
                        @unless($partnerWorkspace)<x-explore.breadcrumb :admin="$adminWorkspace" :items="[
                            ['label' => $workspaceName, 'href' => route($workspaceHome)],
                            ['label' => $pageTitle ?? trim($__env->yieldContent('title', 'Dashboard'))],
                        ]" />@endunless
                    @show
                </div>
                @if($adminWorkspace)
                    <x-explore.admin-profile />
                @elseif(! $partnerWorkspace)
                    <p class="es-workspace__identity">{{ auth('web')->user()?->name }}</p>
                @endif
            </header>

            <main id="konten" tabindex="-1" class="es-workspace__main @yield('admin-main-class') @yield('partner-main-class')">
                @unless($adminWorkspace || $partnerWorkspace)
                    <x-explore.heading :title="$pageTitle ?? trim($__env->yieldContent('title', 'Dashboard'))" :level="1" />
                @endunless
                @if($adminWorkspace && session('admin_status'))
                    <x-explore.alert tone="success">{{ session('admin_status') }}</x-explore.alert>
                @endif
                @if($adminWorkspace && session('admin_status_error'))
                    <x-explore.alert tone="danger">{{ session('admin_status_error') }}</x-explore.alert>
                @endif
                @if($partnerWorkspace && session('partner_status'))
                    <x-explore.alert tone="success">{{ session('partner_status') }}</x-explore.alert>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <x-explore.drawer id="es-main-drawer" :partner="$partnerWorkspace" />
</x-explore.v2-shell>
