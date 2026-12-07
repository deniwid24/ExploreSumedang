@extends('errors.layout', [
    'status' => 404,
    'title' => 'Halaman Tidak Ditemukan',
    'defaultDescription' => 'Halaman yang Anda cari mungkin sudah dipindahkan, atau alamatnya tidak tepat.',
    'secondaryRoute' => 'kategori.index',
    'secondaryLabel' => 'Jelajahi Katalog',
])
