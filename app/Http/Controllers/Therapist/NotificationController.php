<?php

namespace App\Http\Controllers\Therapist;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI 22 — Daftar notifikasi terapis. PPLKELC-53: terbaca saat diklik, bukan saat halaman dibuka.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->limit(50)->get();

        return view('therapists.notifications.index', compact('notifications'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('therapist.notifications.index')
            ->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
