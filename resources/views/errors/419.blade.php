@php
    $recoveryRoute = match (request()->route()?->getName()) {
        'admin.login.store' => 'admin.login',
        'login.store' => 'login',
        'register.store' => 'register',
        'partner-applications.store' => 'partner-applications.create',
        'partner-email-verification.store', 'partner-email-verification.resend' => 'partner-email-verification.show',
        'partner-email-verification.check.resend' => 'partner-email-verification.check',
        default => null,
    };
@endphp

@extends('errors.layout', [
    'status' => 419,
    'title' => 'Sesi Telah Berakhir',
    'defaultDescription' => 'Sesi formulir sudah kedaluwarsa. Buka kembali formulir dan isi ulang untuk melanjutkan.',
    'actionRoute' => $recoveryRoute ?? 'home',
    'actionLabel' => $recoveryRoute ? 'Buka Ulang Formulir' : 'Kembali ke Beranda',
    'secondaryRoute' => $recoveryRoute ? 'home' : null,
    'secondaryLabel' => 'Kembali ke Beranda',
])
