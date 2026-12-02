@php($admin = auth('web')->user())
<div class="es-admin-topbar-end">
    <time class="es-admin-date" datetime="{{ now()->toDateString() }}"><x-explore.admin-icon name="calendar" />{{ now()->locale('id')->translatedFormat('l, d M Y') }}</time>
    <details class="es-admin-profile" data-admin-profile>
        <summary aria-label="Menu akun administrator">
            <span class="es-admin-avatar"><x-explore.admin-icon name="profile" /></span>
            <span class="es-admin-profile__label"><strong>{{ $admin->name }}</strong><small>Administrator</small></span>
            <x-explore.admin-icon name="profile-chevron" />
        </summary>
        <div class="es-admin-profile__menu">
            <a class="es-admin-profile__settings" href="{{ route('admin.settings.edit') }}">Pengaturan Akun</a>
            <x-explore.logout />
        </div>
    </details>
</div>
