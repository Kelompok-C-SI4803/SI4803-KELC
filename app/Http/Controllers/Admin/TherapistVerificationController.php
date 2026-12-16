<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TherapistDocument;
use App\Models\TherapistProfile;
use App\Support\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TherapistVerificationController extends Controller
{
    // Menampilkan daftar terapis yang menunggu verifikasi
    public function index(): View
    {
        $therapists = TherapistProfile::with(['user', 'documents'])
            ->where('status', 'pending')
            ->get();

        return view('admin.therapists.verification.index', compact('therapists'));
    }

    // Menampilkan detail dokumen terapis tertentu
    public function show($id): View
    {
        $therapist = TherapistProfile::with(['user', 'documents'])->findOrFail($id);

        return view('admin.therapists.verification.show', compact('therapist'));
    }

    public function download(TherapistDocument $document): StreamedResponse
    {
        $expectedDirectory = 'documents/'.$document->therapist_profile_id.'/';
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

        AuditTrail::record('therapist.document_viewed', 'therapist_document', $document->id);

        return $disk->download($filePath, $document->document_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // Aksi menyetujui terapis
    public function approve($id): RedirectResponse
    {
        $berhasil = $this->changeStatus($id, 'approved');

        return $this->backToVerification(
            $berhasil,
            'Berhasil! Terapis telah disetujui.',
            'Terapis ini sudah disetujui sebelumnya.',
        );
    }

    // Aksi menolak terapis (alasan wajib)
    public function reject(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
            'rejection_reason.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $berhasil = $this->changeStatus($id, 'rejected', $validated['rejection_reason']);

        return $this->backToVerification(
            $berhasil,
            'Pendaftaran terapis ditolak.',
            'Pendaftaran terapis ini sudah ditolak sebelumnya.',
        );
    }

    // AUDIT 8: status dicek dan diubah di dalam satu transaksi (baris dikunci),
    // dan pencatatan audit ikut di dalamnya, sehingga tidak ada perubahan tanpa log.
    private function changeStatus($id, string $status, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($id, $status, $reason) {
            $therapist = TherapistProfile::query()->lockForUpdate()->findOrFail($id);

            if ($therapist->status === $status) {
                return false;
            }

            $old = ['status' => $therapist->status];

            $therapist->update([
                'status' => $status,
                'rejection_reason' => $reason,
                'verified_at' => now(),
                'verified_by' => auth()->id(),
            ]);

            AuditTrail::record(
                'therapist.'.$status,
                'therapist_profile',
                $therapist->id,
                $old,
                array_filter(['status' => $status, 'rejection_reason' => $reason]),
            );

            return true;
        });
    }

    private function backToVerification(bool $berhasil, string $success, string $error): RedirectResponse
    {
        return redirect()->route('admin.therapists.verification')
            ->with($berhasil ? 'success' : 'error', $berhasil ? $success : $error);
    }
}
