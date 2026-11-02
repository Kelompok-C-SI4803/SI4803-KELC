@extends('layouts.admin')

@section('title', 'Detail Verifikasi Terapis')

@section('admin_content')
<style>
    .verif-card {
        background: var(--color-white);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: var(--shadow-sm);
        margin-bottom: 1.5rem;
    }
    .verif-card h2 { font-size: 1.1rem; font-weight: 800; margin-bottom: 1rem; }
    .verif-card p { margin-bottom: 0.4rem; }
    .doc-list { list-style: disc; padding-left: 1.25rem; }
    .doc-list li { margin-bottom: 0.5rem; }
    .action-row { display: grid; grid-template-columns: auto 1fr; gap: 1.5rem; align-items: start; }
    .btn-success {
        background-color: var(--color-success);
        color: var(--color-white);
        border-color: var(--color-success);
    }
    .btn-success:hover { background-color: #166534; color: var(--color-white); text-decoration: none; }
    @media (max-width: 768px) { .action-row { grid-template-columns: 1fr; } }
</style>

<div class="page-head">
    <div>
        <h1>Detail Berkas Terapis</h1>
        <p class="page-sub"><a href="{{ route('admin.therapists.verification') }}">&larr; Kembali ke daftar</a></p>
    </div>
</div>

<div class="verif-card">
    <p><strong>Nama Lengkap:</strong> {{ $therapist->user->name ?? '-' }}</p>
    <p><strong>Email:</strong> {{ $therapist->user->email ?? '-' }}</p>
    <p><strong>Nomor Telepon:</strong> {{ $therapist->user->phone ?? '-' }}</p>
    <p><strong>Status Saat Ini:</strong> {{ strtoupper($therapist->status) }}</p>
    @if ($therapist->rejection_reason)
        <p><strong>Alasan Penolakan:</strong> {{ $therapist->rejection_reason }}</p>
    @endif
</div>

<div class="verif-card">
    <h2>Dokumen Pendukung</h2>
    @if ($therapist->documents && $therapist->documents->count() > 0)
        <ul class="doc-list">
            @foreach ($therapist->documents as $doc)
                <li>
                    {{ $doc->document_type ?? 'Dokumen' }}
                    <a href="{{ route('admin.therapists.documents.download', $doc) }}"
                       target="_blank" rel="noopener" class="btn btn-secondary btn-sm"
                       aria-label="Lihat file berkas {{ $doc->document_type ?? 'dokumen' }}">
                        Lihat File Berkas
                    </a>
                </li>
            @endforeach
        </ul>
    @else
        <p style="color: var(--color-text-muted);">Belum ada dokumen yang diunggah.</p>
    @endif
</div>

<div class="action-row">
    <form action="{{ route('admin.therapists.approve', $therapist->id) }}" method="POST">
        @csrf
        @method('PATCH')
        <button type="submit" class="btn btn-success">Setujui (Approve)</button>
    </form>

    <form action="{{ route('admin.therapists.reject', $therapist->id) }}" method="POST">
        @csrf
        @method('PATCH')
        <div class="form-group">
            <label class="form-label" for="rejection_reason">Alasan penolakan (wajib jika menolak)</label>
            <textarea id="rejection_reason" name="rejection_reason" rows="3" required
                class="form-control @error('rejection_reason') is-invalid @enderror">{{ old('rejection_reason') }}</textarea>
            @error('rejection_reason')
                <p class="invalid-feedback" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="btn btn-danger"
                onclick="return confirm('Yakin ingin menolak pendaftaran ini?')">Tolak (Reject)</button>
    </form>
</div>
@endsection