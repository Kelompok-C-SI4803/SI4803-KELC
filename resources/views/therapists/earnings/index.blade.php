@extends('layouts.app')

@section('title', 'Pendapatan')

@section('content')
    @php
        $rupiah = fn ($angka) => 'Rp '.number_format((float) $angka, 0, ',', '.');
        $statusPenarikan = ['pending' => 'Menunggu diproses', 'settled' => 'Selesai', 'failed' => 'Gagal', 'refunded' => 'Dikembalikan'];
    @endphp

    <div class="page-head">
        <div>
            <h1>Pendapatan</h1>
            <p class="page-sub">Riwayat layanan selesai, pendapatan bersih, dan penarikan saldo Anda.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('therapist.withdrawals.create') }}">Tarik saldo</a>
    </div>

    <h2 class="section-title">Ringkasan</h2>
    <dl class="stats-grid">
        <div class="stat-card">
            <dt>Saldo saat ini</dt>
            <dd>{{ $rupiah($balance) }}</dd>
        </div>
        <div class="stat-card">
            <dt>Pendapatan bulan ini</dt>
            <dd>{{ $rupiah($earnedThisMonth) }}</dd>
        </div>
        <div class="stat-card">
            <dt>Poin reward</dt>
            <dd>{{ number_format($rewardPoints, 0, ',', '.') }}</dd>
        </div>
    </dl>

    <h2 class="section-title">Layanan selesai</h2>

    @if ($monthInvalid)
        <div class="alert alert-danger" role="alert">
            <div><strong>Galat:</strong> Format bulan tidak valid, jadi semua bulan ditampilkan.</div>
        </div>
    @endif

    <form class="form-row" method="GET" action="{{ route('therapist.earnings.index') }}">
        <div class="form-group">
            <label class="form-label" for="bulan">Saring per bulan</label>
            <input class="form-control" type="month" id="bulan" name="bulan" value="{{ $month }}">
        </div>
        <button type="submit" class="btn btn-primary">Terapkan</button>
        @if ($month)
            <a class="btn btn-secondary" href="{{ route('therapist.earnings.index') }}">Tampilkan semua bulan</a>
        @endif
    </form>

    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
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
    </div>

    <nav class="pager" aria-label="Halaman riwayat layanan">
        @if ($orders->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $orders->previousPageUrl() }}">Sebelumnya</a>
        @endif
        @if ($orders->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $orders->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>

    <h2 class="section-title">Riwayat penarikan</h2>
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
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
    </div>
@endsection