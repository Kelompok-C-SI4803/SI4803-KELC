<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\TimeSlot;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI 15 — Jadwal ulang pesanan oleh pelanggan (maksimal H-2).
 */
class OrderRescheduleController extends Controller
{
    public function create(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        if (! $order->canBeRescheduledByCustomer()) {
            return redirect()->route('orders.mine')->with(
                'error',
                'Pesanan ini tidak dapat dijadwalkan ulang. Jadwal ulang hanya bisa dilakukan untuk pesanan yang belum berjalan, paling lambat 2 hari sebelum jadwal.'
            );
        }

        $order->load(['therapistProfile.user:id,name', 'service:id,name']);

        $slots = TimeSlot::bookable()
            ->where('therapist_profile_id', $order->therapist_profile_id)
            ->whereKeyNot($order->time_slot_id)
            ->orderBy('slot_date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (TimeSlot $slot) => $order->slotFitsDuration($slot))
            ->groupBy(fn (TimeSlot $slot) => $slot->slot_date->toDateString());

        return view('orders.reschedule', compact('order', 'slots'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id, 403);

        $data = $request->validate([
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
        ], [
            'time_slot_id.required' => 'Pilih salah satu slot baru.',
            'time_slot_id.exists' => 'Slot yang dipilih tidak ditemukan.',
        ]);

        try {
            $order->rescheduleTo(TimeSlot::findOrFail($data['time_slot_id']));
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.mine')->with(
            'status',
            "Jadwal pesanan {$order->order_number} dipindah ke ".$order->booking_date->format('d/m/Y').' pukul '.substr($order->booking_time, 0, 5).' WIB. DP tidak berubah.'
        );
    }
}
