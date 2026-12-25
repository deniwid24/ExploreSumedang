<?php

namespace App\Http\Controllers;

use App\Http\PartnerProfilePhotos;
use App\Http\Requests\SavePartnerProfilePhotoRequest;
use App\Http\Requests\UpdateAdminPasswordRequest;
use App\Http\Requests\UpdateAdminProfileRequest;
use App\Http\UpdateOwnAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.settings', ['administrator' => $request->user('web')]);
    }

    public function update(UpdateAdminProfileRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->name($request, 'admin', $request->validated('name'));

        return to_route('admin.settings.edit')->with('admin_status', 'Nama administrator diperbarui.');
    }

    public function password(UpdateAdminPasswordRequest $request, UpdateOwnAccount $account): RedirectResponse
    {
        $account->password($request, 'admin', 'admin.settings.edit', $request->validated('current_password'), $request->validated('password'));

        return to_route('admin.settings.edit')->with('admin_status', 'Kata sandi diperbarui. Sesi lain perlu masuk kembali.');
    }

    public function updatePhoto(SavePartnerProfilePhotoRequest $request, PartnerProfilePhotos $photos): RedirectResponse
    {
        $administrator = $request->user('web');
        $path = $photos->store($request->validated('photo'), (int) $administrator->getKey());
        $oldPath = $administrator->profile_photo_path;
        DB::transaction(function () use ($administrator, $path): void {
            $administrator->forceFill(['profile_photo_path' => $path])->saveOrFail();
        });
        $photos->deleteOwned($oldPath, (int) $administrator->getKey());

        return to_route('admin.settings.edit')->with('admin_status', 'Foto profil diperbarui.');
    }

    public function photo(Request $request, PartnerProfilePhotos $photos): StreamedResponse
    {
        $path = $request->user('web')->profile_photo_path;
        abort_if(! is_string($path) || $path === '', 404);
        $owner = preg_match('/\Apartner-profile-photos\/(\d+)-/', $path, $matches) === 1 ? (int) $matches[1] : 0;
        abort_unless($owner === (int) $request->user('web')->getKey(), 404);

        return $photos->response($path);
    }
}
