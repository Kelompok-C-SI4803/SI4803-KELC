<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TherapistProfile;
use Illuminate\Http\Request;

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
        $therapist->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Pendaftaran terapis ditolak.');
    }
}