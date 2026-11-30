<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionReportController extends Controller
{
    public const TYPES = [
        'down_payment' => 'Uang muka (DP)',
        'final_payment' => 'Pelunasan',
        'cancellation_compensation' => 'Kompensasi pembatalan',
        'refund' => 'Pengembalian dana',
        'withdrawal' => 'Penarikan saldo',
    ];

    public const STATUSES = [
        'pending' => 'Menunggu',
        'settled' => 'Berhasil',
        'failed' => 'Gagal',
        'refunded' => 'Dikembalikan',
    ];

    public function index(Request $request): View
    {
        $filters = $this->validated($request);

        $query = $this->filtered($filters);

        $summary = [
            'count' => (clone $query)->count(),
            'total' => (float) (clone $query)->sum('amount'),
        ];

        $transactions = $query
            ->with(['order', 'user'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.transactions.index', [
            'transactions' => $transactions,
            'summary' => $summary,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validated($request);

        $query = $this->filtered($filters)->with(['order', 'user'])->orderByDesc('id');

        $filename = 'laporan-transaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['No. Transaksi', 'Tanggal', 'No. Pesanan', 'Pengguna', 'Jenis', 'Metode', 'Status', 'Jumlah (Rp)']);

            $query->chunkById(200, function ($rows) use ($out) {
                foreach ($rows as $trx) {
                    fputcsv($out, [
                        $this->csvSafe($trx->transaction_number),
                        $trx->created_at?->format('Y-m-d H:i'),
                        $this->csvSafe($trx->order?->order_number ?? '-'),
                        $this->csvSafe($trx->user?->name ?? '-'),
                        self::TYPES[$trx->type] ?? $trx->type,
                        $trx->payment_method,
                        self::STATUSES[$trx->status] ?? $trx->status,
                        number_format((float) $trx->amount, 2, '.', ''),
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{from: ?string, to: ?string, type: ?string, status: ?string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'type' => ['nullable', Rule::in(array_keys(self::TYPES))],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ], [
            'to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        return [
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'type' => $data['type'] ?? null,
            'status' => $data['status'] ?? null,
        ];
    }

    private function filtered(array $filters): Builder
    {
        return Transaction::query()
            ->when($filters['from'], fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['to'], fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($filters['type'], fn ($q, $v) => $q->where('type', $v))
            ->when($filters['status'], fn ($q, $v) => $q->where('status', $v));
    }

    /** Mencegah injeksi rumus spreadsheet pada sel CSV. */
    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
