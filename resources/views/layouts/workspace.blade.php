<x-explore.v2-shell :title="trim($__env->yieldContent('title', $workspaceName))" :theme="$workspaceTheme">
    <div class="es-workspace">
        <aside class="es-workspace__sidebar">
            <div class="es-workspace__sticky" data-es-drawer-dock>
                <div class="es-workspace__menu" data-es-drawer-content>
                    <div class="es-workspace__brand">
                        <x-explore.brand />
                        <p>{{ $workspaceName }}</p>
                    </div>
                    <nav class="es-workspace__navigation" aria-label="Navigasi {{ $workspaceName }}">
                        <x-explore.workspace-navigation :links="$workspaceLinks" :groups="$workspaceGroups" />
                    </nav>
                    <div class="es-workspace__account">
                        <x-explore.logout />
                    </div>
                </div>
            </div>
        </aside>

        <div class="es-workspace__body">
            <header class="es-workspace__topbar">
                <div class="es-workspace__topbar-start">
                    <x-explore.drawer-trigger id="es-main-drawer" />
                    <x-explore.brand class="es-workspace__mobile-brand" />
                    @section('workspace-breadcrumb')
                        <x-explore.breadcrumb :items="[
                            ['label' => $workspaceName, 'href' => route($workspaceHome)],
                            ['label' => trim($__env->yieldContent('title', 'Dashboard'))],
                        ]" />
                    @show
                </div>
                <p class="es-workspace__identity">{{ auth('web')->user()?->name }}</p>
            </header>

            <main id="konten" tabindex="-1" class="es-workspace__main">
                <x-explore.heading :title="trim($__env->yieldContent('title', 'Dashboard'))" :level="1" />
                @yield('content')
            </main>
        </div>
    </div>
    <x-explore.drawer id="es-main-drawer" />
</x-explore.v2-shell>
