@props(['admin' => false, 'iconSrc' => null])
<form method="POST" action="{{ route('logout') }}" {{ $attributes }}>
    @csrf
    <x-explore.button type="submit" variant="secondary">
        @if($admin)<x-explore.admin-icon name="logout" />
        @elseif($iconSrc)<img src="{{ $iconSrc }}" alt="">@endif
        Keluar
    </x-explore.button>
</form>
