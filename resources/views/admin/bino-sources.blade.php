@extends('layouts.admin')
@section('title', 'Data Bino AI')
@section('admin-main-class', 'es-admin-operations es-ops-bino')

@section('content')
    <x-explore.admin-operations-heading title="Data Bino AI" description="Tinjau sumber informasi katalog publik dan pengelolaan Bino AI.">
        <x-explore.button variant="secondary" disabled><x-explore.admin-icon name="ops-sync" />Sinkronkan Data</x-explore.button>
        <x-explore.button disabled>Tambah Sumber Data</x-explore.button>
    </x-explore.admin-operations-heading>

    <div class="es-admin-stat-grid es-ops-stats">
        <x-explore.admin-stat label="Sumber Katalog Publik" :value="$destinationCount + $businessCount" icon="ops-sources" :hint="$destinationCount.' wisata · '.$businessCount.' UMKM'" />
        <x-explore.admin-stat label="Quick Prompts" value="—" icon="ops-prompts" tone="gold" hint="Pengelolaan prompt belum tersedia" />
        <x-explore.admin-stat label="Integrasi AI" value="Belum aktif" icon="ops-provider" hint="Provider AI belum terhubung" />
    </div>

    <section class="es-admin-panel es-ops-knowledge" aria-labelledby="es-bino-knowledge">
        <header class="es-ops-knowledge__toolbar">
            <div>
                <h2 id="es-bino-knowledge">Basis Pengetahuan &amp; Rujukan AI</h2>
                <p>Referensi dari katalog wisata dan UMKM yang tampil di website.</p>
                <x-explore.admin-badge status="inactive" label="Sinkronisasi belum tersedia" />
            </div>
            <div class="es-ops-knowledge__filters">
                <x-explore.admin-filter compact :action="route('admin.bino.index')" :reset="route('admin.bino.index')" :search="$search" placeholder="Cari sumber informasi…">
                    <input type="hidden" name="source" value="{{ $filter }}">
                </x-explore.admin-filter>
                <nav class="es-ops-tabs" aria-label="Sumber data Bino AI">
                    @foreach(['all' => 'Semua Sumber', 'wisata' => 'Wisata', 'kuliner' => 'Kuliner', 'umkm' => 'UMKM'] as $key => $label)
                        <a href="{{ route('admin.bino.index', ['source' => $key, 'q' => $search]) }}" @if($filter === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
        </header>
        <x-explore.admin-table label="Sumber informasi Bino AI" :columns="['Sumber Informasi', 'Jenis', 'Status Katalog', 'Diperbarui']" :paginator="$sources" empty="Belum ada rujukan publik yang cocok.">
            @foreach($sources as $source)
                <tr>
                    <th scope="row"><a class="es-ops-link" href="{{ route($source->source.'.show', $source->slug) }}">{{ $source->name }}</a></th>
                    <td>{{ $source->source === 'wisata' ? 'Wisata' : 'UMKM' }}</td>
                    <td><x-explore.admin-badge status="published" label="Publik" /></td>
                    <td>{{ $source->updated_at ? \Illuminate\Support\Carbon::parse($source->updated_at)->format('d/m/Y') : '—' }}</td>
                </tr>
            @endforeach
        </x-explore.admin-table>
    </section>

    <section class="es-admin-panel es-ops-card" aria-labelledby="es-bino-prompts">
        <h2 id="es-bino-prompts">Quick Prompts</h2>
        <p>Topik pencarian cepat yang dipakai pada halaman publik. Penyimpanan prompt dan penggunaan AI belum tersedia.</p>
        <ul class="es-ops-topics">
            @foreach($topics as [$icon, $label, $query])
                <li><a class="es-ops-link" href="{{ route('admin.bino.index', ['q' => $query]) }}"><img src="{{ asset('images/bino-v2/'.$icon.'.svg') }}" alt="">{{ $label }}</a></li>
            @endforeach
        </ul>
        <div><x-explore.button variant="secondary" disabled>Tambah Quick Prompt</x-explore.button></div>
    </section>
@endsection
