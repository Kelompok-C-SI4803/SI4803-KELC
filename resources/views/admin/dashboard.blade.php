@extends('layouts.admin')

@section('title', 'Dasbor')

@section('content')
    <h1>Dasbor Admin</h1>
    <p>Ringkasan kondisi platform PijatNetra saat ini.</p>

    <dl class="stats">
        <div class="stat">
            <dt>Total Pengguna</dt>
            <dd>{{ number_format($stats['users'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat">
            <dt>Terapis Terverifikasi</dt>
            <dd>{{ number_format($stats['therapists_approved'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat">
            <dt>Terapis Menunggu Verifikasi</dt>
            <dd>{{ number_format($stats['therapists_pending'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat">
            <dt>Total Transaksi</dt>
            <dd>
                {{ number_format($stats['transactions'], 0, ',', '.') }}
                <small>Nilai pembayaran masuk: Rp {{ number_format($stats['payments_total'], 0, ',', '.') }}</small>
            </dd>
        </div>
        <div class="stat">
            <dt>Total Pesanan</dt>
            <dd>{{ number_format($stats['orders'], 0, ',', '.') }}</dd>
        </div>
        <div class="stat">
            <dt>Layanan Aktif di Katalog</dt>
            <dd>{{ number_format($stats['services_active'], 0, ',', '.') }}</dd>
        </div>
    </dl>

    <h2>Pintasan</h2>
    <div class="actions">
        <a class="btn" href="{{ route('admin.services.index') }}">Kelola Katalog Layanan</a>
        <a class="btn btn-outline" href="{{ route('admin.commission.edit') }}">Atur Komisi Platform</a>
    </div>
@endsection