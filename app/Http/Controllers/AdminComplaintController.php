<?php

namespace App\Http\Controllers;

use App\Http\ContactLink;
use App\Models\VisitorComplaint;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $sources = VisitorComplaint::SOURCES;
        $statuses = VisitorComplaint::STATUSES;
        $query = VisitorComplaint::query();
        $filters = [];
        foreach (['source' => $sources, 'status' => $statuses] as $key => $allowed) {
            $value = $request->query($key);
            if (is_string($value) && isset($allowed[$value])) {
                $query->where($key, $value);
                $filters[$key] = $value;
            }
        }

        $messages = $query->latest('id')->paginate(10)->appends($filters);
        $messages->through(function (VisitorComplaint $item): array {
            $row = $item->only(['id', 'status', 'source', 'created_at']);
            $row['category'] = VisitorComplaint::CATEGORIES[$item->category] ?? 'Lainnya';
            try {
                $body = $item->only(['subject', 'message', 'contact', 'full_name']);
                $body['email'] = ContactLink::email($body['contact']);
                $body['whatsapp'] = ContactLink::whatsapp($body['contact']);
                $row['body'] = $body;
            } catch (DecryptException) {
                // A test copy can have a different key. Never display ciphertext or replace the original.
                $row['body'] = null;
            }

            return $row;
        });

        return view('admin.complaints', compact('messages', 'sources', 'statuses', 'filters'));
    }

    public function update(Request $request, VisitorComplaint $complaint): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(VisitorComplaint::STATUSES))]]);
        $complaint->status = $data['status'];
        abort_unless($complaint->save(), 503);

        return back()->with('inbox_saved', 'Status pengaduan #'.$complaint->getKey().' diperbarui.');
    }
}
