@extends('layouts.workspace', [
    'workspaceName' => 'Area Mitra',
    'workspaceTheme' => 'mitra',
    'workspaceHome' => 'mitra.dashboard',
    'workspaceLinks' => [
        'mitra.dashboard' => 'Dashboard',
        'mitra.profile.edit' => 'Kelola Profil Usaha',
        'mitra.products.index' => 'Produk dan Menu',
        'mitra.reviews.index' => 'Review Masuk',
        'mitra.settings.edit' => 'Pengaturan Akun',
    ],
    'workspaceGroups' => [],
])
