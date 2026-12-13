@extends('layouts.admin')

@section('title', 'Verifikasi Terapis')

@section('admin_content')
<div class="page-head">
    <div>
        <h1>Verifikasi Terapis</h1>
        <p class="page-sub">Daftar pendaftaran terapis yang menunggu verifikasi berkas.</p>
    </div>
</div>

@if ($therapists->isEmpty())
    <div class="empty-state">
        <p>Tidak ada terapis yang menunggu verifikasi saat ini.</p>
    </div>
@else
    <div class="table-card">
        <div class="table-scroll">
            <table class="data-table">
                <caption class="sr-only">Daftar terapis menunggu verifikasi</caption>
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nama Terapis</th>
                        <th scope="col">Email</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($therapists as $index => $therapist)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong>{{ $therapist->user->name ?? 'Tidak ada nama' }}</strong></td>
                            <td>{{ $therapist->user->email ?? '-' }}</td>
                            <td><span class="badge badge-warning">{{ $therapist->status }}</span></td>
                            <td>
                                <a href="{{ route('admin.therapists.show', $therapist->id) }}" class="btn btn-primary btn-sm">
                                    Periksa Berkas
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
