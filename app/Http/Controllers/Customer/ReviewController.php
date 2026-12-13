<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function create(Request $request, Order $order): View
    {
        $this->authorizeReview($request, $order);

        return view('customer.reviews.create', compact('order'));
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeReview($request, $order);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            abort_if($locked->review()->exists(), 409, 'Pesanan ini sudah diulas.');

            $locked->review()->create([
                ...$data,
                'customer_id' => $locked->customer_id,
                'therapist_profile_id' => $locked->therapist_profile_id,
                'is_visible' => true,
                'is_moderated' => false,
            ]);
        });

        return redirect()->route('reviews.create', $order)
            ->with('status', 'Terima kasih, ulasan Anda tersimpan.');
    }

    private function authorizeReview(Request $request, Order $order): void
    {
        abort_unless((int) $order->customer_id === (int) $request->user()->id, 403);
        abort_unless($order->status === 'completed', 403);
    }
}
