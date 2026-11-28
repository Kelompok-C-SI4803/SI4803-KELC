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
    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
        <a class="btn btn-primary" href="{{ route('admin.services.index') }}">Kelola Katalog Layanan</a>
        <a class="btn btn-secondary" href="{{ route('admin.commission.edit') }}">Atur Komisi Platform</a>
    </div>
@endsection