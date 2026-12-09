<?php

namespace App\Http\Controllers\Therapist;

use App\Models\Order;
use App\Models\Transaction;
use App\Services\WithdrawalService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * PBI 28 — Riwayat layanan dan pendapatan terapis.
 */
class EarningsController extends TherapistPortalController
{
    private const PER_PAGE = 10;

    public function index(Request $request): View
    {
        $profile = $this->profile($request);

        $rawMonth = (string) $request->query('bulan', '');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawMonth) ? $rawMonth : null;
        $monthInvalid = $rawMonth !== '' && $month === null;

        $base = Order::query()
            ->where('therapist_profile_id', $profile->id)
            ->where('status', 'completed');

        $filtered = (clone $base)->when($month, function ($query) use ($month) {
            [$start, $end] = $this->monthRange($month);
            $query->whereBetween('completed_at', [$start, $end]);
        });

        $totals = (clone $filtered)->selectRaw(
            'COUNT(*) as jumlah, COALESCE(SUM(total_amount), 0) as total, '
            .'COALESCE(SUM(platform_commission), 0) as komisi, COALESCE(SUM(therapist_earning), 0) as bersih'
        )->first();

        $orders = (clone $filtered)
            ->with('service')
            ->withExists(['transactions as is_settled' => fn ($query) => $query
                ->where('type', 'final_payment')
                ->where('status', 'settled')])
            ->latest('completed_at')
            ->simplePaginate(self::PER_PAGE)
            ->withQueryString();

        [$thisMonthStart, $thisMonthEnd] = $this->monthRange(now(Order::TIMEZONE)->format('Y-m'));
        $earnedThisMonth = (clone $base)
            ->whereBetween('completed_at', [$thisMonthStart, $thisMonthEnd])
            ->sum('therapist_earning');

        $withdrawals = Transaction::query()
            ->where('user_id', $profile->user_id)
            ->where('type', 'withdrawal')
            ->latest()
            ->limit(10)
            ->get();

        return view('therapists.earnings.index', [
            'balance' => (float) $profile->balance,
            'rewardPoints' => (int) $profile->reward_points,
            'earnedThisMonth' => (float) $earnedThisMonth,
            'orders' => $orders,
            'totals' => $totals,
            'month' => $month,
            'monthInvalid' => $monthInvalid,
            'withdrawals' => $withdrawals,
            'providers' => WithdrawalService::PROVIDERS,
        ]);
    }

    /** Awal dan akhir bulan (WIB) dalam zona waktu aplikasi, sesuai penyimpanan completed_at. */
    private function monthRange(string $month): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01', Order::TIMEZONE)->startOfMonth();
        $zone = config('app.timezone');

        return [
            $start->copy()->timezone($zone),
            $start->copy()->endOfMonth()->timezone($zone),
        ];
    }
}
