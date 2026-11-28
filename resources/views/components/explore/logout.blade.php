<form method="POST" action="{{ route('logout') }}" {{ $attributes }}>
    @csrf
    <x-explore.button type="submit" variant="secondary">Keluar</x-explore.button>
</form>
