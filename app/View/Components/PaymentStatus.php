<?php

namespace App\View\Components;

use App\Models\Order;
use App\Support\OrderPayment;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class PaymentStatus extends Component
{
    public OrderPayment $payment;

    /** @param  string  $type  down_payment | final_payment */
    public function __construct(public Order $order, public string $type = 'down_payment')
    {
        $this->payment = $type === 'final_payment'
            ? OrderPayment::settlement($order)
            : OrderPayment::downPayment($order);
    }

    public function render(): View
    {
        return view('components.payment-status');
    }
}
