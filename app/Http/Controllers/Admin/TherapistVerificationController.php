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

    // Aksi menyetujui terapis
    public function approve($id)
    {
        $therapist = TherapistProfile::findOrFail($id);
        $therapist->update(['status' => 'approved']);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Berhasil! Terapis telah disetujui.');
    }

    // Aksi menolak terapis
    public function reject(Request $request, $id)
    {
        $therapist = TherapistProfile::findOrFail($id);
        $therapist->update(['status' => 'rejected']);

        return redirect()->route('admin.therapists.verification')
            ->with('success', 'Pendaftaran terapis ditolak.');
    }
}
