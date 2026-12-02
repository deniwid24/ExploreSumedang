@props(['admin' => false])
<form method="POST" action="{{ route('logout') }}" {{ $attributes }}>
    @csrf
    <x-explore.button type="submit" variant="secondary">
        @if($admin)<x-explore.admin-icon name="logout" />@endif
        Keluar
    </x-explore.button>
</form>
