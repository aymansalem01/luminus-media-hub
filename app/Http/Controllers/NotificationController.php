<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The bell: your notices, newest first. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notices' => $user->notifications()->latest()->paginate(30),
            // College people see it inside the LMS; everyone else on the main site.
            'layout' => $user->account_type->group() === 'school' ? 'layouts.lms' : 'layouts.academy',
        ]);
    }

    /** Mark one notice read and go to what it is about (a path on this site only). */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notice = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notice->markAsRead();

        $path = (string) ($notice->data['path'] ?? '/');
        // Only same-site paths: "/lms/…", never "//other.site" or "https://…".
        if (! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            $path = '/';
        }

        return redirect()->to($path);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('All notifications marked as read.'));
    }
}
