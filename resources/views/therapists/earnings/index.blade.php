@extends('layouts.app')

@section('title', 'Pendapatan')

@section('styles')
<style>
    .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin: 1rem 0 1.5rem; }
    .summary-card { background: var(--color-white); border: 2px solid var(--color-black); border-radius: 12px; padding: 1rem 1.25rem; }
    .summary-card dt { font-weight: 600; color: var(--color-text-secondary); }
    .summary-card dd { font-size: 1.6rem; font-weight: 800; color: var(--color-blue-primary); }
    .filter-form { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: flex-end; margin-bottom: 1rem; }
    .filter-form .form-group { margin: 0; }
    .table-wrap { overflow-x: auto; margin-bottom: 1rem; }
    .earn-table { width: 100%; border-collapse: collapse; background: var(--color-white); }
    .earn-table caption { text-align: left; font-weight: 700; padding: 0.5rem 0; }
    .earn-table th, .earn-table td { border: 2px solid var(--color-black); padding: 0.55rem 0.75rem; text-align: left; vertical-align: top; }
    .earn-table thead th { background: var(--color-blue-ice); }
    .earn-table .num { text-align: right; white-space: nowrap; }
    .earn-table tfoot th, .earn-table tfoot td { background: var(--color-blue-ice); font-weight: 800; }
    .pager { display: flex; gap: 0.5rem; margin: 1rem 0 2rem; }
</style>
@endsection

@section('content')
    @php
        $rupiah = fn ($angka) => 'Rp '.number_format((float) $angka, 0, ',', '.');
        $statusPenarikan = ['pending' => 'Menunggu diproses', 'settled' => 'Selesai', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'];
    @endphp

    <h1>Pendapatan</h1>
    <p class="form-hint">Riwayat layanan selesai, pendapatan bersih, dan penarikan saldo Anda.</p>

    <h2>Ringkasan</h2>
    <dl class="summary-grid">
        <div class="summary-card">
            <dt>Saldo saat ini</dt>
            <dd>{{ $rupiah($balance) }}</dd>
        </div>
        <div class="summary-card">
            <dt>Pendapatan bulan ini</dt>
            <dd>{{ $rupiah($earnedThisMonth) }}</dd>
        </div>
        <div class="summary-card">
            <dt>Poin reward</dt>
            <dd>{{ number_format($rewardPoints, 0, ',', '.') }}</dd>
        </div>
    </dl>
    <p><a class="btn btn-primary" href="{{ route('therapist.withdrawals.create') }}">Tarik saldo</a></p>

    <h2>Layanan selesai</h2>

    @if ($monthInvalid)
        <div class="alert alert-danger" role="alert">
            <div><strong>Galat:</strong> Format bulan tidak valid, jadi semua bulan ditampilkan.</div>
        </div>
    @endif

    <form class="filter-form" method="GET" action="{{ route('therapist.earnings.index') }}">
        <div class="form-group">
            <label class="form-label" for="bulan">Saring per bulan</label>
            <input class="form-control" type="month" id="bulan" name="bulan" value="{{ $month }}">
        </div>
        <button type="submit" class="btn btn-primary">Terapkan</button>
        @if ($month)
            <a class="btn btn-secondary" href="{{ route('therapist.earnings.index') }}">Tampilkan semua bulan</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="earn-table">
            <caption>
                Pesanan selesai {{ $month ? 'bulan '.\Carbon\Carbon::createFromFormat('Y-m', $month)->format('m/Y') : '(semua bulan)' }}:
                {{ $totals->jumlah }} pesanan
            </caption>
            <thead>
                <tr>
                    <th scope="col">Selesai (WIB)</th>
                    <th scope="col">Pesanan</th>
                    <th scope="col">Layanan</th>
                    <th scope="col" class="num">Total</th>
                    <th scope="col" class="num">Komisi platform</th>
                    <th scope="col" class="num">Pendapatan bersih</th>
                    <th scope="col">Pembayaran</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td>{{ $order->completed_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <th scope="row">{{ $order->order_number }}</th>
                        <td>{{ $order->service->name }}</td>
                        <td class="num">{{ $rupiah($order->total_amount) }}</td>
                        @if ($order->is_settled)
                            <td class="num">{{ $rupiah($order->platform_commission) }}</td>
                            <td class="num">{{ $rupiah($order->therapist_earning) }}</td>
                            <td>Lunas</td>
                        @else
                            <td class="num">-</td>
                            <td class="num">-</td>
                            <td>Menunggu pelunasan</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada pesanan selesai{{ $month ? ' pada bulan ini' : '' }}.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th scope="row" colspan="3">Total</th>
                    <td class="num">{{ $rupiah($totals->total) }}</td>
                    <td class="num">{{ $rupiah($totals->komisi) }}</td>
                    <td class="num">{{ $rupiah($totals->bersih) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <nav class="pager" aria-label="Halaman riwayat layanan">
        @if ($orders->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>
        @endif
        @if ($orders->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $orders->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>

    <h2>Riwayat penarikan</h2>
    <div class="table-wrap">
        <table class="earn-table">
            <caption>10 penarikan terakhir</caption>
            <thead>
                <tr>
                    <th scope="col">Diajukan (WIB)</th>
                    <th scope="col" class="num">Jumlah</th>
                    <th scope="col">Tujuan</th>
                    <th scope="col">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($withdrawals as $withdrawal)
                    <tr>
                        <td>{{ $withdrawal->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</td>
                        <td class="num">{{ $rupiah($withdrawal->amount) }}</td>
                        <td>
                            {{ $providers[$withdrawal->destination_provider] ?? '-' }}
                            @if ($withdrawal->destination_account)
                                ••••{{ substr($withdrawal->destination_account, -4) }}
                            @endif
                        </td>
                        <td>{{ $statusPenarikan[$withdrawal->status] ?? $withdrawal->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada penarikan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
