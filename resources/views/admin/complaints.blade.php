@extends('layouts.admin')
@section('title', 'Pengaduan')
@section('admin-main-class', 'es-admin-operations')
@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/es-311.css') }}">
@endpush
@section('content')
    <x-explore.admin-operations-heading title="Pengaduan" description="Pesan dari halaman Tentang dan Pusat Bantuan Mitra.">
        <a class="es-button es-button--secondary" href="{{ route('admin.reports.index') }}">Laporan</a>
    </x-explore.admin-operations-heading>
    <div class="es311">
        @if(session('inbox_saved'))<p role="status">{{ session('inbox_saved') }}</p>@endif
        @error('status')<p role="alert">{{ $message }}</p>@enderror
        <form class="es-admin-panel es311-panel es311-row" method="GET" action="{{ route('admin.complaints.index') }}">
            @foreach(['source' => ['Sumber', $sources], 'status' => ['Status', $statuses]] as $key => $option)
                <label>{{ $option[0] }}
                    <select name="{{ $key }}">
                        <option value="">Semua</option>
                        @foreach($option[1] as $value => $label)
                            <option value="{{ $value }}" @selected(($filters[$key] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <button class="es-button es-button--primary" type="submit">Terapkan</button>
            <a class="es-button es-button--secondary" href="{{ route('admin.complaints.index') }}">Reset</a>
        </form>
        <p>{{ $messages->total() }} pengaduan · Balasan dibuka di aplikasi email atau WhatsApp. Periksa tujuan sebelum mengirim.</p>
        @forelse($messages as $row)
            <article class="es-admin-panel es311-panel">
                <div class="es311-meta">
                    <strong>#{{ $row['id'] }} · {{ $sources[$row['source']] ?? 'Sumber belum tercatat' }}</strong>
                    <span>{{ $row['category'] }}</span>
                    <span>{{ $row['created_at']?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
                    <span class="es311-pill">{{ $statuses[$row['status']] ?? 'Belum diketahui' }}</span>
                </div>
                @if($row['body'] === null)
                    <p role="alert">Isi pesan tidak dapat dibaca. Periksa kunci enkripsi lingkungan ini tanpa mengganti kunci asli.</p>
                @else
                    @php
                        $body = $row['body'];
                    @endphp
                    <details>
                        <summary>{{ $body['subject'] }}</summary>
                        <p class="es311-message">{{ $body['message'] }}</p>
                        <p><strong>{{ $body['full_name'] }}</strong> · {{ $body['contact'] }}</p>
                        <div class="es311-row">
                            @if($body['email'])
                                <a class="es-button es-button--secondary" href="{{ $body['email'] }}">Balas lewat email</a>
                            @elseif($body['whatsapp'])
                                <a class="es-button es-button--secondary" href="{{ $body['whatsapp'] }}" target="_blank" rel="noopener noreferrer">Balas lewat WhatsApp</a>
                            @endif
                        </div>
                    </details>
                    <form class="es311-row" method="POST" action="{{ route('admin.complaints.update', $row['id']) }}">
                        @csrf
                        @method('PATCH')
                        <label>Status pengaduan #{{ $row['id'] }}
                            <select name="status">
                                @foreach($statuses as $value => $label)
                                    <option value="{{ $value }}" @selected($value === $row['status'])>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="es-button es-button--primary" type="submit">Simpan status</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="es-admin-panel es311-panel">Tidak ada pengaduan di halaman ini.</div>
        @endforelse
        @if($messages->count())<x-explore.admin-pagination :paginator="$messages" />@endif
    </div>
@endsection
