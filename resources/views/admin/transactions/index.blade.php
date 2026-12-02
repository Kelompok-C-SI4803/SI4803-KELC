@extends('layouts.admin')

@section('title', 'Laporan Transaksi')

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Laporan Transaksi</h1>
            <p class="page-sub">Seluruh transaksi platform, terbaru di atas. Gunakan filter lalu ekspor ke CSV.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong> periksa isian filter.
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.transactions.index') }}" class="form-card">
        <div class="form-group">
            <label for="from" class="form-label">Dari tanggal</label>
            <input type="date" id="from" name="from" value="{{ request('from') }}" class="form-control">
        </div>
        <div class="form-group">
            <label for="to" class="form-label">Sampai tanggal</label>
            <input type="date" id="to" name="to" value="{{ request('to') }}" class="form-control">
        </div>
        <div class="form-group">
            <label for="type" class="form-label">Jenis transaksi</label>
            <select id="type" name="type" class="form-control">
                <option value="">Semua jenis</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="status" class="form-label">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
            <a class="btn btn-secondary" href="{{ route('admin.transactions.export', request()->query()) }}">Ekspor CSV</a>
        </div>
    </form>

    <dl class="stats-grid" style="margin-top: 1.5rem;">
        <div class="stat-card">
            <dt>Jumlah transaksi (sesuai filter)</dt>
            <dd>{{ number_format($summary['count'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat-card">
            <dt>Total nominal (sesuai filter)</dt>
            <dd>Rp {{ number_format($summary['total'], 0, ',', '.') }}</dd>
        </div>
    </dl>

    <div class="table-card" style="margin-top: 1.5rem;">
        <div class="table-scroll">
            <table class="data-table">
                <caption>Daftar transaksi</caption>
                <thead>
                    <tr>
                        <th scope="col">No. Transaksi</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">No. Pesanan</th>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Status</th>
                        <th scope="col">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $trx)
                        <tr>
                            <th scope="row">{{ $trx->transaction_number }}</th>
                            <td>{{ $trx->created_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $trx->order?->order_number ?? '-' }}</td>
                            <td>{{ $trx->user?->name ?? '-' }}</td>
                            <td>{{ $types[$trx->type] ?? $trx->type }}</td>
                            <td>{{ $statuses[$trx->status] ?? $trx->status }}</td>
                            <td>Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Belum ada transaksi yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="pager">
        @if ($transactions->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $transactions->previousPageUrl() }}">Halaman sebelumnya</a>
        @endif
        @if ($transactions->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $transactions->nextPageUrl() }}">Halaman berikutnya</a>
        @endif
    </div>
@endsection
