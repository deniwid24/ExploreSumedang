@extends('layouts.public-v2')

@section('title', 'Akun saya')

@section('content')
    <div class="es-container es-service-page es-service-stack">
        <x-explore.heading title="Akun saya" :level="1" />
        <div class="es-account__panels">
            <x-explore.card class="es-service-stack" aria-labelledby="account-identity-title">
                <x-explore.heading id="account-identity-title" title="Identitas akun" />
                <dl class="es-account__identity">
                    <div>
                        <dt>Nama</dt>
                        <dd>{{ $account->name }}</dd>
                    </div>
                    <div>
                        <dt>Email</dt>
                        <dd>{{ $account->email }}</dd>
                    </div>
                    <div>
                        <dt>Verifikasi email</dt>
                        <dd><span @class(['es-badge', $account->hasVerifiedEmail() ? 'es-tone--success' : 'es-tone--warning'])>
                            {{ $account->hasVerifiedEmail() ? 'Email terverifikasi' : 'Email belum terverifikasi' }}
                        </span></dd>
                    </div>
                </dl>

                @if($canVerifyEmail)
                    <a class="es-button es-button--primary" href="{{ route('partner-email-verification.show') }}">Verifikasi email pengajuan mitra</a>
                @endif
                <div class="es-service-actions">
                    @if($dashboardRoute)
                        <a class="es-button es-button--primary" href="{{ route($dashboardRoute) }}">{{ $account->role === 'admin' ? 'Buka Dashboard Admin' : 'Buka Dashboard Mitra' }}</a>
                    @endif
                    <x-explore.logout />
                </div>
            </x-explore.card>

            <x-explore.card class="es-service-stack" aria-labelledby="account-applications-title">
                <x-explore.heading id="account-applications-title" title="Pengajuan mitra" />
                @if($applications->isEmpty() && $applications->onFirstPage())
                    <p><span class="es-badge es-tone--info">Belum mengajukan</span></p>
                @elseif($applications->isEmpty())
                    <p>Tidak ada pengajuan di halaman ini.</p>
                @else
                    <ul class="es-account__applications">
                        @foreach($applications as $application)
                            @php
                                [$status, $tone] = match ($application->status) {
                                    \App\Models\PartnerApplication::STATUS_PENDING => ['Menunggu persetujuan', 'warning'],
                                    \App\Models\PartnerApplication::STATUS_APPROVED => ['Disetujui', 'success'],
                                    \App\Models\PartnerApplication::STATUS_REJECTED => ['Ditolak', 'danger'],
                                    default => ['Status belum diketahui', 'info'],
                                };
                            @endphp
                            <li>
                                <div>
                                    <strong>{{ $application->business_name }}</strong>
                                    @if($application->created_at)
                                        <time datetime="{{ $application->created_at->toDateString() }}">{{ $application->created_at->locale('id')->translatedFormat('j F Y') }}</time>
                                    @endif
                                </div>
                                <span class="es-badge es-tone--{{ $tone }}">{{ $status }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if($applications->hasPages())
                    <nav class="es-service-actions" aria-label="Halaman pengajuan mitra">
                        @if($applications->previousPageUrl())
                            <a class="es-button es-button--secondary" href="{{ $applications->previousPageUrl() }}">Pengajuan sebelumnya</a>
                        @endif
                        @if($applications->nextPageUrl())
                            <a class="es-button es-button--secondary" href="{{ $applications->nextPageUrl() }}">Pengajuan berikutnya</a>
                        @endif
                    </nav>
                @endif

                @if($account->role === 'user')
                    <div class="es-account__registration">
                        @if($registrationAvailable)
                            <a class="es-button es-button--primary" href="{{ route('partner-applications.create') }}">Daftar Mitra</a>
                        @else
                            <p>Pendaftaran mitra belum dibuka.</p>
                            <a class="es-button es-button--secondary" href="{{ route('partner-applications.create') }}">Lihat informasi pendaftaran</a>
                        @endif
                    </div>
                @endif
            </x-explore.card>
        </div>
    </div>
@endsection
