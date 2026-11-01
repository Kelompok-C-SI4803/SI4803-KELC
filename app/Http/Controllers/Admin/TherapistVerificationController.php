<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\TherapistDocument;
use App\Models\TherapistProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TherapistVerificationController extends Controller
{
    // Menampilkan daftar terapis yang menunggu verifikasi
    public function index()
    {
        // Mengambil profil terapis beserta relasi user dan dokumennya
        $therapists = TherapistProfile::with(['user', 'documents'])
            ->where('status', 'pending') // Sesuaikan nama kolom status jika di migrasi berbeda (misal: verification_status)
            ->get();

        return view('admin.therapists.verification.index', compact('therapists'));
    }

    // Menampilkan detail dokumen terapis tertentu
    public function show($id)
    {
        $therapist = TherapistProfile::with(['user', 'documents'])->findOrFail($id);

        return view('admin.therapists.verification.show', compact('therapist'));
    }

    public function downloadDocument(TherapistProfile $therapistProfile, TherapistDocument $document): StreamedResponse
    {
        $expectedDirectory = 'documents/'.$therapistProfile->getKey().'/';
        $filePath = $document->file_path;

        abort_unless(
            Str::startsWith($filePath, $expectedDirectory)
                && ! Str::contains($filePath, ['..', '\\']),
            404,
        );

        $disk = Storage::disk('local');
        abort_unless($disk->exists($filePath), 404);

        if ($document->integrity_hash !== null) {
            $actualHash = hash_file('sha256', $disk->path($filePath));

            if ($actualHash === false) {
                throw new RuntimeException('Gagal memverifikasi integritas dokumen terapis.');
            }

            abort_unless(hash_equals($document->integrity_hash, $actualHash), 500, 'Integritas dokumen tidak valid.');
        }

        AuditLog::record('therapist_document.downloaded', $document);

        return $disk->download($filePath, $document->document_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Aksi menyetujui terapis
    public function approve($id)
    {
        $therapist = TherapistProfile::findOrFail($id);
        $therapist->update([
            'status' => 'approved',
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Berhasil! Terapis telah disetujui.');
    }

    // Aksi menolak terapis
    public function reject(Request $request, $id)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
        ]);

        $therapist = TherapistProfile::findOrFail($id);
        $therapist->update([
            'status' => 'rejected',
            'rejection_reason' => $data['rejection_reason'],
        ]);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Pendaftaran terapis ditolak.');
    }
}
