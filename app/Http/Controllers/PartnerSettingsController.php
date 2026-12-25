<?php

namespace App\Http\Controllers;

use App\Http\PartnerProfilePhotos;
use App\Http\Requests\SavePartnerProfilePhotoRequest;
use App\Http\Requests\UpdatePartnerPasswordRequest;
use App\Http\Requests\UpdatePartnerProfileRequest;
use App\Http\UpdateOwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('mitra.settings', ['partner' => $request->user('web')]);
    }

    public function update(UpdatePartnerProfileRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->name($request, 'mitra', $request->validated('name'));

        return to_route('mitra.settings.edit')->with('partner_status', 'Nama akun diperbarui.');
    }

    public function password(UpdatePartnerPasswordRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->password($request, 'mitra', 'mitra.settings.edit', $request->validated('current_password'), $request->validated('password'));

        return to_route('mitra.settings.edit')->with('partner_status', 'Kata sandi diperbarui. Sesi lain perlu masuk kembali.');
    }

    public function updatePhoto(SavePartnerProfilePhotoRequest $request, PartnerProfilePhotos $photos): RedirectResponse
    {
        $partner = $request->user('web');
        $path = $photos->store($request->validated('photo'), (int) $partner->getKey());
        $oldPath = $partner->profile_photo_path;

        DB::transaction(function () use ($partner, $path): void {
            $partner->forceFill(['profile_photo_path' => $path])->saveOrFail();
        });
        $photos->deleteOwned($oldPath, (int) $partner->getKey());

        return to_route('mitra.settings.edit')->with('partner_status', 'Foto profil diperbarui.');
    }

    public function photo(Request $request, PartnerProfilePhotos $photos): StreamedResponse
    {
        $path = $request->user('web')->profile_photo_path;
        abort_if(! is_string($path) || $path === '', 404);

        $owner = preg_match('/\Apartner-profile-photos\/(\d+)-/', $path, $matches) === 1 ? (int) $matches[1] : 0;
        abort_unless($owner === (int) $request->user('web')->getKey(), 404);

        return $photos->response($path);
    }

    public function destroyPhoto(Request $request, PartnerProfilePhotos $photos): RedirectResponse
    {
        $partner = $request->user('web');
        $path = $partner->profile_photo_path;
        $partner->forceFill(['profile_photo_path' => null])->saveOrFail();
        $photos->deleteOwned($path, (int) $partner->getKey());

        return to_route('mitra.settings.edit')->with('partner_status', 'Foto profil dihapus.');
    }
}
