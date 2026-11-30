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
            return response()->json(['message' => 'Transaksi tidak dikenal.']);
        }

        if ((int) round((float) $payload['gross_amount']) !== (int) round((float) $transaksi->amount)) {
            return response()->json(['message' => 'Nominal tidak sesuai.'], 400);
        }

        $status = (string) ($payload['transaction_status'] ?? '');
        $fraud = (string) ($payload['fraud_status'] ?? 'accept');

        $berhasil = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
        $gagal = in_array($status, ['deny', 'cancel', 'expire', 'failure'], true);

        if ($berhasil) {
            $transaksi->type === 'down_payment'
                ? $uangMuka->selesaikanDariGateway($transaksi, $payload)
                : $pelunasan->selesaikanDariGateway($transaksi, $payload);
        } elseif ($gagal && $transaksi->status === 'pending') {
            $transaksi->update(['status' => 'failed', 'notes' => "Midtrans: {$status}"]);

            AuditTrail::record(
                'payment.failed',
                'order',
                $transaksi->order_id,
                ['status' => 'pending'],
                ['status' => 'failed', 'transaction_id' => $transaksi->id, 'gateway_status' => $status],
            );
        }

        return response()->json(['message' => 'OK']);
    }
}
