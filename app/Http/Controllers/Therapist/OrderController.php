<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Order;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends TherapistPortalController
{
    public function index(Request $request)
    {
        $profile = $this->profile($request);

        $orders = Order::query()
            ->with(['customer', 'service'])
            ->where('therapist_profile_id', $profile->id)
            ->where('status', 'pending_approval')
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get();

        return view('therapists.orders.index', compact('orders'));
    }

    public function accept(Request $request, Order $order)
    {
        $this->ensureOwnOrder($request, $order);

        try {
            $order->confirm();
        } catch (DomainException) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return back()->with('success', "Pesanan {$order->order_number} diterima.");
    }

    public function reject(Request $request, Order $order)
    {
        $this->ensureOwnOrder($request, $order);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        try {
            $rejected = DB::transaction(function () use ($order, $data) {
                $current = Order::query()->lockForUpdate()->findOrFail($order->id);

                if ($current->status !== 'pending_approval') {
                    return false;
                }

                $current->cancel('therapist', $data['reason']);

                return true;
            });
        } catch (DomainException) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        if (! $rejected) {
            return back()->with('error', 'Pesanan ini sudah diproses.');
        }

        return back()->with('success', "Pesanan {$order->order_number} ditolak.");
    }

    private function ensureOwnOrder(Request $request, Order $order): void
    {
        abort_unless(
            (int) $order->therapist_profile_id === (int) $this->profile($request)->id,
            403
        );
    }
}
