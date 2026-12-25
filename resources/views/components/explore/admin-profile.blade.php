@php($admin = auth('web')->user())
<div class="es-admin-topbar-end">
    <div class="es-admin-calendar" data-admin-calendar>
        <button type="button" class="es-admin-date" data-admin-calendar-open aria-haspopup="dialog" aria-expanded="false">
            <x-explore.admin-icon name="calendar" />
            <time datetime="{{ now()->toDateString() }}">{{ now()->locale('id')->translatedFormat('l, d M Y') }}</time>
        </button>
        <div class="es-admin-calendar__popover" data-admin-calendar-popover role="dialog" aria-label="Kalender" hidden>
            <div class="es-admin-calendar__header">
                <button type="button" data-admin-calendar-prev aria-label="Bulan sebelumnya">‹</button>
                <strong data-admin-calendar-title></strong>
                <button type="button" data-admin-calendar-next aria-label="Bulan berikutnya">›</button>
            </div>
            <div class="es-admin-calendar__week" aria-hidden="true"><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span></div>
            <div class="es-admin-calendar__days" data-admin-calendar-days></div>
        </div>
    </div>
    <details class="es-admin-profile" data-admin-profile>
        <summary aria-label="Menu akun administrator">
            <span class="es-admin-avatar">
                @if($admin->profile_photo_path)
                    <img src="{{ route('admin.settings.photo') }}" alt="">
                @else
                    <x-explore.admin-icon name="profile" />
                @endif
            </span>
            <span class="es-admin-profile__label"><strong>{{ $admin->name }}</strong><small>Administrator</small></span>
            <x-explore.admin-icon name="profile-chevron" />
        </summary>
        <div class="es-admin-profile__menu">
            <a class="es-admin-profile__settings" href="{{ route('admin.settings.edit') }}">Pengaturan Akun</a>
            <x-explore.logout />
        </div>
    </details>
</div>
