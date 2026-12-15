<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\DownPaymentService;
use App\Services\OrderSettlementService;
use App\Services\Payment\MidtransGateway;
use App\Support\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * R3 AC1–AC2 — Notifikasi pembayaran Midtrans. Status Transaction hanya berubah lewat sini, bukan tombol.
 */
class MidtransWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        MidtransGateway $gateway,
        DownPaymentService $uangMuka,
        OrderSettlementService $pelunasan,
    ): JsonResponse {
        $payload = $request->all();

        if (! $gateway->validSignature($payload)) {
            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        $transaksi = Transaction::query()->where('transaction_number', $payload['order_id'])->first();

        if (! $transaksi) {
            return response()->json(['message' => 'Transaksi tidak dikenal.'], 404);
        }

        if ((int) round((float) $payload['gross_amount']) !== (int) round((float) $transaksi->amount)) {
            return response()->json(['message' => 'Nominal tidak sesuai.'], 400);
        }

        if ($gateway->isSettled($payload)) {
            $transaksi->type === 'down_payment'
                ? $uangMuka->selesaikanDariGateway($transaksi, $payload)
                : $pelunasan->selesaikanDariGateway($transaksi, $payload);
        } elseif ($gateway->isFailed($payload)) {
            $this->markTransactionFailed($transaksi, (string) ($payload['transaction_status'] ?? 'failed'));
        }

        return response()->json(['message' => 'OK']);
    }

    private function markTransactionFailed(Transaction $transaksi, string $gatewayStatus): void
    {
        DB::transaction(function () use ($transaksi, $gatewayStatus): void {
            $lockedTx = Transaction::query()->lockForUpdate()->find($transaksi->id);

            if (! $lockedTx || $lockedTx->status !== 'pending') {
                return;
            }

            $lockedTx->update([
                'status' => 'failed',
                'notes' => "Midtrans: {$gatewayStatus}",
            ]);

            AuditTrail::record(
                'payment.failed',
                'order',
                $lockedTx->order_id,
                ['status' => 'pending'],
                [
                    'status' => 'failed',
                    'transaction_id' => $lockedTx->id,
                    'gateway_status' => $gatewayStatus,
                ],
            );
        });
    }
}
