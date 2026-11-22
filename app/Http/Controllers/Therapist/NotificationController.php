<?php

namespace App\Http\Controllers\Therapist;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI 22 — Daftar notifikasi terapis. Membuka halaman menandai semuanya terbaca.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->limit(50)->get();
        $unreadIds = $user->unreadNotifications()->pluck('id')->all();

        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('therapists.notifications.index', compact('notifications', 'unreadIds'));
    }
}
