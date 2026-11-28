@extends('layouts.workspace', [
    'workspaceName' => 'Portal Admin',
    'workspaceTheme' => 'admin',
    'workspaceHome' => 'admin.dashboard',
    'workspaceLinks' => [
        'admin.dashboard' => 'Dashboard',
        'admin.categories.index' => 'Kelola Kategori',
        'admin.partners.index' => 'Akun Mitra',
        'admin.reviews.index' => 'Rating & Ulasan',
        'admin.bino.index' => 'Data Bino AI',
        'admin.reports.index' => 'Laporan',
        'admin.settings.edit' => 'Pengaturan',
    ],
    'workspaceGroups' => [
        'Data Tempat & Usaha' => [
            'admin.destinations.index' => 'Data Wisata',
            'admin.umkms.index' => 'Data UMKM',
        ],
    ],
])
