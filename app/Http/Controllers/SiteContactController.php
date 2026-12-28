<?php

namespace App\Http\Controllers;

use App\Http\ContactLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiteContactController extends Controller
{
    private function contacts(): array
    {
        return (array) DB::table('site_contacts')->where('id', 1)->first(['email', 'instagram', 'whatsapp', 'address']);
    }

    public function about(): View
    {
        $publicContact = $this->contacts();
        $contactLinks = [
            'email' => ContactLink::email($publicContact['email'] ?? null),
            'whatsapp' => ContactLink::whatsapp($publicContact['whatsapp'] ?? null),
            'instagram' => empty($publicContact['instagram']) ? null
                : 'https://www.instagram.com/'.rawurlencode(ltrim($publicContact['instagram'], '@')).'/',
        ];

        return view('about.index', compact('publicContact', 'contactLinks'));
    }

    public function edit(): View
    {
        return view('admin.contacts', ['contact' => $this->contacts()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['present', 'nullable', 'string', 'email:filter', 'max:254'],
            'instagram' => ['present', 'nullable', 'string', 'regex:/^@?[a-zA-Z0-9_](?:[a-zA-Z0-9_.]{0,28}[a-zA-Z0-9_])?$/D', 'not_regex:/\.\./'],
            'whatsapp' => ['bail', 'present', 'nullable', 'string', 'max:24', function ($attribute, $value, $fail) {
                if (! ContactLink::whatsapp($value)) {
                    $fail('Periksa nomor WhatsApp. Gunakan awalan 08 atau kode negara seperti +62.');
                }
            }],
            'address' => ['present', 'nullable', 'string', 'max:300'],
        ], [
            'instagram.regex' => 'Isi nama pengguna Instagram tanpa tautan, maksimal 30 karakter.',
            'instagram.not_regex' => 'Nama Instagram tidak boleh mengandung dua titik berurutan.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'address.max' => 'Alamat maksimal 300 karakter.',
        ]);

        if ($data['instagram'] !== null) {
            $data['instagram'] = '@'.ltrim($data['instagram'], '@');
        }
        DB::table('site_contacts')->upsert([['id' => 1] + $data], ['id'], array_keys($data));

        return to_route('admin.settings.contacts')->with('contact_saved', 'Kontak publik berhasil diperbarui.');
    }
}
