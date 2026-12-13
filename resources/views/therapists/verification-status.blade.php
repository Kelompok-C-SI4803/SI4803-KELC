@extends('layouts.app')

@section('title', 'Status Verifikasi Terapis')

@section('content')
    <div class="page-narrow">
        <div class="page-head">
            <h1>Status Pendaftaran Terapis</h1>
        </div>

        @if ($profile->status === 'rejected')
            <section class="card" aria-labelledby="status-title">
                <div class="card-head">
                    <h2 class="card-title" id="status-title">Pendaftaran Ditolak</h2>
                    <span class="badge badge-danger">Ditolak</span>
                </div>
                <p>Admin belum dapat menyetujui pendaftaran Anda. Silakan tinjau alasan berikut.</p>
                <div class="card-actions">
                    <div class="alert alert-danger">
                        <div>
                            <strong>Alasan penolakan:</strong>
                            <p>{{ $profile->rejection_reason ?: 'Admin belum memberikan alasan.' }}</p>
                        </div>
                    </div>
                </div>
            </section>
        @elseif ($profile->status === 'approved')
            <section class="card" aria-labelledby="status-title">
                <div class="card-head">
                    <h2 class="card-title" id="status-title">Pendaftaran Disetujui</h2>
                    <span class="badge badge-success">Disetujui</span>
                </div>
                <p>Akun terapis Anda telah diverifikasi dan fitur portal sudah dapat digunakan.</p>
            </section>
        @else
            <section class="card" aria-labelledby="status-title" role="status">
                <div class="card-head">
                    <h2 class="card-title" id="status-title">Menunggu Verifikasi Admin</h2>
                    <span class="badge badge-warning">Menunggu</span>
                </div>
                <p>Pendaftaran dan dokumen Anda telah diterima. Fitur jadwal, tarif, dan wilayah layanan akan tersedia setelah admin menyetujui pendaftaran Anda.</p>
            </section>
        @endif

        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('home') }}">Kembali ke beranda</a>
        </div>
    </div>
@endsection