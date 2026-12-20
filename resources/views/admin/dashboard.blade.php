@extends('layouts.admin')

@section('title', 'Dasbor Admin')

@section('admin_content')
    <div class="page-head">
        <div>
            <h1>Dasbor Admin</h1>
            <p class="page-sub">Ringkasan kondisi platform PijatNetra saat ini.</p>
        </div>
    </div>

    <dl class="stats-grid">
        <div class="stat-card">
            <dt>Total Pengguna</dt>
            <dd>{{ number_format($stats['users'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat-card">
            <dt>Terapis Terverifikasi</dt>
            <dd>{{ number_format($stats['therapists_approved'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat-card">
            <dt>Terapis Menunggu Verifikasi</dt>
            <dd>{{ number_format($stats['therapists_pending'], 0, ',', '.') }}</dd>
            <a class="stat-link" href="{{ route('admin.therapists.verification') }}">Tinjau pendaftaran</a>
        </div>
        <div class="stat-card">
            <dt>Total Transaksi</dt>
            <dd>
                {{ number_format($stats['transactions'], 0, ',', '.') }}
                <span class="stat-note">Pembayaran masuk: Rp {{ number_format($stats['payments_total'], 0, ',', '.') }}</span>
            </dd>
        </div>
        <div class="stat-card">
            <dt>Pendapatan Platform (Komisi)</dt>
            <dd>
                Rp {{ number_format($stats['commission_total'], 0, ',', '.') }}
                <span class="stat-note">
                    Pendapatan terapis: Rp {{ number_format($stats['earning_total'], 0, ',', '.') }}
                    dari {{ number_format($stats['settled_orders'], 0, ',', '.') }} pesanan lunas
                </span>
            </dd>
        </div>
        <div class="stat-card">
            <dt>Total Pesanan</dt>
            <dd>{{ number_format($stats['orders'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat-card">
            <dt>Layanan Aktif di Katalog</dt>
            <dd>{{ number_format($stats['services_active'], 0, ',', '.') }}</dd>
        </div>
    </dl>

    <h2 class="section-title">Pintasan</h2>
    <div class="admin-shortcuts">
        <a class="btn btn-primary" href="{{ route('admin.services.index') }}">Kelola Katalog Layanan</a>
        <a class="btn btn-secondary" href="{{ route('admin.commission.edit') }}">Atur Komisi Platform</a>
    </div>

    <h2 class="section-title" id="judul-pesanan">Pesanan</h2>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div>
                <strong>Galat:</strong> periksa pilihan filter.
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.dashboard') }}" class="form-card">
        <div class="form-group">
            <label for="status" class="form-label">Filter status pesanan</label>
            <select id="status" name="status" class="form-control">
                <option value="">Semua status</option>
                @foreach ($statusLabels as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="urut" class="form-label">Urutkan pesanan</label>
            <select id="urut" name="urut" class="form-control">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
        </div>
    </form>

    <div class="table-card admin-spaced-sm">
        <div class="table-scroll">
            <table class="data-table" aria-labelledby="judul-pesanan">
                <caption>Daftar pesanan, urutan: {{ $sorts[$sort] ?? $sorts['default'] }}</caption>
                <thead>
                    <tr>
                        <th scope="col">No. Pesanan</th>
                        <th scope="col">Pelanggan</th>
                        <th scope="col">Terapis</th>
                        <th scope="col">Layanan</th>
                        <th scope="col">Jadwal</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <th scope="row">{{ $order->order_number }}</th>
                            <td>{{ $order->customer?->name ?? '-' }}</td>
                            <td>{{ $order->therapistProfile?->user?->name ?? '-' }}</td>
                            <td>{{ $order->service?->name ?? '-' }}</td>
                            <td>{{ $order->booking_date->format('d/m/Y') }}, {{ substr($order->booking_time, 0, 5) }}</td>
                            <td>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                            <td>{{ $statusLabels[$order->status] ?? $order->status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">Belum ada pesanan{{ request('status') ? ' dengan status ini' : '' }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="pager">
        @if ($orders->previousPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $orders->previousPageUrl() }}">Halaman sebelumnya</a>
        @endif
        @if ($orders->nextPageUrl())
            <a class="btn btn-secondary btn-sm" href="{{ $orders->nextPageUrl() }}">Halaman berikutnya</a>
        @endif
    </div>
@endsection
