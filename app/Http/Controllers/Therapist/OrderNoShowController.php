<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Order;
use App\Services\OrderNoShowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderNoShowController extends TherapistPortalController
{
    public function store(Request $request, Order $order, OrderNoShowService $service): RedirectResponse
    {
        abort_unless(
            (int) $order->therapist_profile_id === (int) $this->profile($request)->id,
            403
        );

        $data = $request->validate([
            'keterangan' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'keterangan.required' => 'Keterangan wajib diisi.',
            'keterangan.min' => 'Keterangan minimal 10 karakter.',
            'keterangan.max' => 'Keterangan maksimal 500 karakter.',
        ]);

        try {
            $service->report($order, $data['keterangan']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Laporan untuk pesanan {$order->order_number} terkirim. Pelanggan punya "
            .OrderNoShowService::disputeMinutes().' menit untuk membantah.');
    }
}
