<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVisitorComplaintRequest;
use App\Models\VisitorComplaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class VisitorComplaintController extends Controller
{
    public function store(StoreVisitorComplaintRequest $request): JsonResponse|RedirectResponse
    {
        $complaint = VisitorComplaint::query()->create(
            ['source' => 'visitor'] + $request->safe()->only(['full_name', 'contact', 'category', 'subject', 'message']),
        );

        abort_unless($complaint->exists, 503);

        $message = 'Pengaduan berhasil tersimpan. Admin dapat menindaklanjuti lewat kontak yang Anda berikan.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 201)
                ->header('Cache-Control', 'private, no-store');
        }

        return to_route('about.index')->with('complaint_status', $message);
    }
}
