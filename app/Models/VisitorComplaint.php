<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['full_name', 'contact', 'category', 'subject', 'message'])]
class VisitorComplaint extends Model
{
    public const CATEGORIES = [
        'wisata' => 'Masalah informasi wisata',
        'kuliner' => 'Masalah informasi kuliner',
        'oleh_oleh' => 'Masalah informasi oleh-oleh',
        'kerajinan' => 'Masalah informasi kerajinan',
        'akun_mitra' => 'Masalah akun mitra',
        'saran' => 'Saran dan masukan',
        'lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return [
            'full_name' => 'encrypted',
            'contact' => 'encrypted',
            'subject' => 'encrypted',
            'message' => 'encrypted',
        ];
    }
}
