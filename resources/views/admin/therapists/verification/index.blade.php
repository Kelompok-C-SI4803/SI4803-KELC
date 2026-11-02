@extends('layouts.admin')

@section('title', 'Verifikasi Terapis')

@section('admin_content')
<style>
    .verif-table-wrap {
        background: var(--color-white);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        box-shadow: var(--shadow-sm);
        overflow-x: auto;
    }
    .verif-table { width: 100%; border-collapse: collapse; text-align: left; }
    .verif-table th, .verif-table td { padding: 0.85rem 1rem; border-bottom: 1px solid var(--color-border); }
    .verif-table th {
        background: var(--color-blue-ice);
        color: var(--color-blue-dark);
        font-size: 0.85rem;
        font-weight: 700;
    }
    .verif-table tr:last-child td { border-bottom: none; }
    .status-pill {
        display: inline-block;
        padding: 0.2rem 0.65rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
        background: #fef3c7;
        color: #92400e;
    }
    .verif-empty { text-align: center; color: var(--color-text-muted); padding: 2rem 1rem; }
</style>

<div class="page-head">
    <div>
        <h1>Verifikasi Terapis</h1>
        <p class="page-sub">Daftar pendaftaran terapis yang menunggu verifikasi berkas.</p>
    </div>
</div>

<div class="verif-table-wrap">
    <table class="verif-table">
        <caption class="sr-only" style="position:absolute;left:-9999px;">Daftar terapis menunggu verifikasi</caption>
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
            @forelse ($therapists as $index => $therapist)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><strong>{{ $therapist->user->name ?? 'Tidak ada nama' }}</strong></td>
                    <td>{{ $therapist->user->email ?? '-' }}</td>
                    <td><span class="status-pill">{{ $therapist->status }}</span></td>
                    <td>
                        <a href="{{ route('admin.therapists.show', $therapist->id) }}" class="btn btn-primary btn-sm">
                            Periksa Berkas
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="verif-empty">Tidak ada terapis yang menunggu verifikasi saat ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection