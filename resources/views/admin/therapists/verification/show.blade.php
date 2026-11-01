<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Verifikasi Terapis</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900 font-sans">
    <div class="max-w-4xl mx-auto p-6">
        <a href="{{ route('admin.therapists.verification') }}" class="text-blue-600 hover:underline mb-4 inline-block">&larr; Kembali ke Daftar</a>
        
        <h1 class="text-2xl font-bold mb-6 text-blue-900">Detail Berkas Terapis</h1>

        <div class="bg-white border border-slate-300 rounded p-6 shadow-sm mb-6">
            <p class="mb-2"><strong>Nama Lengkap:</strong> {{ $therapist->user->name ?? '-' }}</p>
            <p class="mb-2"><strong>Email:</strong> {{ $therapist->user->email ?? '-' }}</p>
            <p class="mb-2"><strong>Nomor Telepon:</strong> {{ $therapist->user->phone ?? '-' }}</p>
            <p class="mb-2"><strong>Status Saat Ini:</strong> <span class="uppercase font-bold text-blue-700">{{ $therapist->status }}</span></p>
        </div>

        <div class="bg-white border border-slate-300 rounded p-6 shadow-sm mb-6">
            <h2 class="text-lg font-bold mb-4 border-b pb-2">Dokumen Pendukung</h2>
            @if($therapist->documents && $therapist->documents->count() > 0)
                <ul class="list-disc pl-5 mb-4">
                    @foreach($therapist->documents as $doc)
                        <li class="mb-2">
                            <span>{{ $doc->document_type ?? 'Dokumen' }}</span> - 
                            <a href="{{ route('admin.therapists.documents.download', [$therapist->id, $doc->id]) }}" class="text-blue-600 underline font-medium">
                                Unduh File Berkas
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-slate-500">Belum ada dokumen yang diunggah.</p>
            @endif
        </div>

        <div class="flex gap-4">
            <!-- Form Approve -->
            <form action="{{ route('admin.therapists.approve', $therapist->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-medium rounded border border-emerald-800">
                    Setujui (Approve)
                </button>
            </form>

            <!-- Form Reject -->
            <form action="{{ route('admin.therapists.reject', $therapist->id) }}" method="POST" class="max-w-md">
                @csrf
                @method('PATCH')
                <label for="rejection_reason" class="block mb-2 font-medium">Alasan penolakan</label>
                <textarea
                    id="rejection_reason"
                    name="rejection_reason"
                    rows="3"
                    maxlength="2000"
                    required
                    class="block w-full mb-3 rounded border border-slate-400 p-2"
                >{{ old('rejection_reason') }}</textarea>
                @error('rejection_reason')
                    <p class="mb-3 text-rose-700" role="alert">{{ $message }}</p>
                @enderror
                <button type="submit" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-medium rounded border border-rose-800" onclick="return confirm('Yakin ingin menolak pendaftaran ini?')">
                    Tolak (Reject)
                </button>
            </form>
        </div>
    </div>
</body>
</html>