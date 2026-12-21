<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * PPLKELC-53 — Klik notifikasi: tandai terbaca, lalu buka halaman terkait.
 */
class NotificationOpenController extends Controller
{
    public function __invoke(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();

        $item = DatabaseNotification::query()->findOrFail($notification);

        // Notifikasi milik orang lain ditolak dengan 403.
        abort_unless(
            $item->notifiable_type === $user->getMorphClass() && (int) $item->notifiable_id === $user->id,
            403,
        );

        $item->markAsRead();

        $orderId = $item->data['order_id'] ?? null;

        // Notifikasi lama atau tanpa target: kembali ke daftar tanpa error.
        if ($orderId === null) {
            return redirect($this->listUrl($user));
        }

        $order = Order::query()->with('therapistProfile')->find($orderId);

        if ($order === null) {
            return redirect($this->listUrl($user))
                ->with('error', 'Pesanan untuk notifikasi ini sudah tidak tersedia.');
        }

        $sebagaiTerapis = $user->role === 'therapist' && $order->therapistProfile?->user_id === $user->id;
        $sebagaiPelanggan = $user->role === 'customer' && $order->customer_id === $user->id;

        // Pesanan milik orang lain tidak boleh dibuka lewat tautan notifikasi.
        abort_unless($sebagaiTerapis || $sebagaiPelanggan, 403);

        return redirect($sebagaiTerapis ? $this->therapistUrl($order) : route('orders.show', $order));
    }

    private function listUrl(User $user): string
    {
        return $user->role === 'therapist' ? route('therapist.notifications.index') : $user->homeUrl();
    }

    private function therapistUrl(Order $order): string
    {
        $anchor = match ($order->status) {
            'pending_approval' => '#pesanan-'.$order->id,
            'confirmed' => '#terkonfirmasi-'.$order->id,
            default => '',
        };

        return route('therapist.orders.index').$anchor;
    }
}
