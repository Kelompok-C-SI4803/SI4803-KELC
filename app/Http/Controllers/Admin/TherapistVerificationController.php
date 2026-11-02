<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TherapistDocument;
use App\Models\TherapistProfile;
use App\Support\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TherapistVerificationController extends Controller
{
    // Menampilkan daftar terapis yang menunggu verifikasi
    public function index()
    {
        $therapists = TherapistProfile::with(['user', 'documents'])
            ->where('status', 'pending')
            ->get();

        return view('admin.therapists.verification.index', compact('therapists'));
    }

    // Menampilkan detail dokumen terapis tertentu
    public function show($id)
    {
        $therapist = TherapistProfile::with(['user', 'documents'])->findOrFail($id);

        return view('admin.therapists.verification.show', compact('therapist'));
    }

    // Unduh/lihat berkas terapis dari disk privat (khusus admin)
    public function download(TherapistDocument $document)
    {
        $disk = Storage::disk('local');

        abort_unless($document->file_path && $disk->exists($document->file_path), 404);

        AuditTrail::record('therapist.document_viewed', 'therapist_document', $document->id);

        return $disk->response(
            $document->file_path,
            $document->document_name ?: basename($document->file_path),
            ['Content-Type' => $document->mime_type ?: 'application/octet-stream']
        );
    }

    // Aksi menyetujui terapis
    public function approve($id)
    {
        $therapist = TherapistProfile::findOrFail($id);
        $old = ['status' => $therapist->status];

        $therapist->update([
            'status' => 'approved',
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        AuditTrail::record('therapist.approved', 'therapist_profile', $therapist->id, $old, [
            'status' => 'approved',
        ]);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Berhasil! Terapis telah disetujui.');
    }

    // Aksi menolak terapis (alasan wajib)
    public function reject(Request $request, $id)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $therapist = TherapistProfile::findOrFail($id);
        $old = ['status' => $therapist->status];

        $therapist->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        AuditTrail::record('therapist.rejected', 'therapist_profile', $therapist->id, $old, [
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Pendaftaran terapis ditolak.');
    }
}
