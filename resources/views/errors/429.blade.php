@extends('errors.layout', [
    'status' => 429,
    'title' => 'Terlalu Banyak Permintaan',
    'defaultDescription' => 'Batas permintaan telah tercapai. Tunggu beberapa saat sebelum mencoba lagi.',
])
