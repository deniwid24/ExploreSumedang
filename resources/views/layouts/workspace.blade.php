@php($adminWorkspace = $workspaceTheme === 'admin')

<x-explore.v2-shell :title="trim($__env->yieldContent('title', $workspaceName))" :theme="$workspaceTheme" :local-fonts="$adminWorkspace">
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
                            <x-explore.workspace-navigation :links="$workspaceLinks" :groups="$workspaceGroups" />
                        @endif
                    </nav>
                    <div class="es-workspace__account">
                        @if($adminWorkspace)
                            <div class="es-admin-identity">
                                <span class="es-admin-avatar"><x-explore.admin-icon name="profile" /></span>
                                <span><strong>{{ auth('web')->user()->name }}</strong><small>Administrator</small></span>
                            </div>
                        @endif
                        <x-explore.logout :admin="$adminWorkspace" />
                    </div>
                </div>
            </div>
        </aside>

        <div class="es-workspace__body">
            <header class="es-workspace__topbar">
                <div class="es-workspace__topbar-start">
                    <x-explore.drawer-trigger id="es-main-drawer" :icon-src="$adminWorkspace ? asset('images/admin-v2/menu.svg') : null" />
                    @if($adminWorkspace)
                        <a href="{{ route('admin.dashboard') }}" class="es-admin-topbar-logo" aria-label="Dashboard Admin">
                            <img src="{{ asset('images/admin-v2/top-logo.png') }}" width="72" height="36" alt="">
                        </a>
                    @else
                        <x-explore.brand class="es-workspace__mobile-brand" />
                    @endif
                    @section('workspace-breadcrumb')
                        <x-explore.breadcrumb :admin="$adminWorkspace" :items="[
                            ['label' => $workspaceName, 'href' => route($workspaceHome)],
                            ['label' => trim($__env->yieldContent('title', 'Dashboard'))],
                        ]" />
                    @show
                </div>
                @if($adminWorkspace)
                    <x-explore.admin-profile />
                @else
                    <p class="es-workspace__identity">{{ auth('web')->user()?->name }}</p>
                @endif
            </header>

            <main id="konten" tabindex="-1" class="es-workspace__main @yield('admin-main-class')">
                @unless($adminWorkspace)
                    <x-explore.heading :title="trim($__env->yieldContent('title', 'Dashboard'))" :level="1" />
                @endunless
                @if($adminWorkspace && session('admin_status'))
                    <x-explore.alert tone="success">{{ session('admin_status') }}</x-explore.alert>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
    <x-explore.drawer id="es-main-drawer" />
</x-explore.v2-shell>
