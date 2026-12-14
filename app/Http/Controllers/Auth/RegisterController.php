<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TherapistDocument;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class RegisterController extends Controller
{
    private const THERAPIST_DOCUMENT_FIELDS = [
        'document_ktp' => 'ktp',
        'document_certificate' => 'certificate',
    ];

    /**
     * Show the application registration form.
     */
    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $this->validateRegistration($request);
        $uploads = $this->prepareTherapistUploads($request, $validated['role']);
        $storedPaths = [];

        try {
            $user = $this->createUserWithProfile($validated, $uploads, $storedPaths);
        } catch (Throwable $exception) {
            $this->cleanupStoredDocuments($storedPaths);

            throw $exception;
        }

        event(new Registered($user));

        Auth::login($user);

        if ($user->isTherapist()) {
            return redirect()->route('therapist.verification-status')
                ->with('success', 'Pendaftaran berhasil! Akun Anda menunggu verifikasi admin.');
        }

        return redirect()->route('profile.edit')->with('success', 'Pendaftaran berhasil! Selamat datang di platform PijatNetra.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRegistration(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'role' => ['required', 'in:customer,therapist'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
            'bio' => ['exclude_unless:role,therapist', 'required', 'string', 'min:20', 'max:2000'],
            'years_of_experience' => ['exclude_unless:role,therapist', 'required', 'integer', 'min:0', 'max:60'],
            'nik' => ['exclude_unless:role,therapist', 'required', 'string', 'digits:16'],
            'document_ktp' => ['exclude_unless:role,therapist', 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'document_certificate' => ['exclude_unless:role,therapist', 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar dalam sistem.',
            'phone.required' => 'Nomor telepon aktif wajib diisi.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.in' => 'Peran harus berupa Pelanggan atau Terapis.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal harus 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'bio.required' => 'Bio dan keahlian wajib diisi untuk pendaftaran mitra terapis.',
            'bio.min' => 'Bio dan keahlian harus terdiri dari minimal 20 karakter.',
            'bio.max' => 'Bio dan keahlian maksimal 2000 karakter.',
            'years_of_experience.required' => 'Pengalaman kerja wajib diisi untuk pendaftaran mitra terapis.',
            'years_of_experience.integer' => 'Pengalaman kerja harus berupa bilangan bulat.',
            'years_of_experience.min' => 'Pengalaman kerja tidak boleh kurang dari 0 tahun.',
            'years_of_experience.max' => 'Pengalaman kerja maksimal 60 tahun.',
            'nik.required' => 'NIK wajib diisi untuk pendaftaran mitra terapis.',
            'nik.digits' => 'NIK harus terdiri dari tepat 16 angka.',
            'document_ktp.required' => 'KTP atau identitas diri wajib diunggah.',
            'document_certificate.required' => 'Sertifikat keahlian wajib diunggah.',
            'document_ktp.mimes' => 'Format KTP harus PDF, JPG, JPEG, atau PNG.',
            'document_certificate.mimes' => 'Format sertifikat harus PDF, JPG, JPEG, atau PNG.',
            'document_ktp.max' => 'Ukuran file KTP maksimal 5MB.',
            'document_certificate.max' => 'Ukuran file sertifikat maksimal 5MB.',
        ]);
    }

    /**
     * @return list<array{file: UploadedFile, type: string, integrity_hash: string, filename: string}>
     */
    private function prepareTherapistUploads(Request $request, string $role): array
    {
        if ($role !== 'therapist') {
            return [];
        }

        $uploads = [];

        foreach (self::THERAPIST_DOCUMENT_FIELDS as $field => $type) {
            $file = $request->file($field);
            $integrityHash = hash_file('sha256', $file->getRealPath());

            if ($integrityHash === false) {
                throw new RuntimeException('Gagal menghitung hash integritas dokumen.');
            }

            $uploads[] = [
                'file' => $file,
                'type' => $type,
                'integrity_hash' => $integrityHash,
                'filename' => Str::uuid().'.'.$file->extension(),
            ];
        }

        return $uploads;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  list<array{file: UploadedFile, type: string, integrity_hash: string, filename: string}>  $uploads
     * @param  list<string>  $storedPaths
     */
    private function createUserWithProfile(array $validated, array $uploads, array &$storedPaths): User
    {
        return DB::transaction(function () use ($validated, $uploads, &$storedPaths): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => strtolower($validated['email']),
                'phone' => $validated['phone'],
                'role' => $validated['role'],
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            if ($user->isTherapist()) {
                $this->createTherapistProfileAndDocuments($user, $validated, $uploads, $storedPaths);
            }

            return $user;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  list<array{file: UploadedFile, type: string, integrity_hash: string, filename: string}>  $uploads
     * @param  list<string>  $storedPaths
     */
    private function createTherapistProfileAndDocuments(User $user, array $validated, array $uploads, array &$storedPaths): void
    {
        $profile = $user->therapistProfile()->create([
            'nik' => $validated['nik'],
            'status' => 'pending',
            'bio' => $validated['bio'],
            'years_of_experience' => $validated['years_of_experience'],
        ]);

        foreach ($uploads as $upload) {
            $directory = 'documents/'.$profile->id.'/'.$upload['type'];
            $path = Storage::disk('local')->putFileAs(
                $directory,
                $upload['file'],
                $upload['filename'],
            );

            if ($path === false) {
                throw new RuntimeException('Gagal menyimpan dokumen pendaftaran terapis.');
            }

            $storedPaths[] = $path;

            TherapistDocument::create([
                'therapist_profile_id' => $profile->id,
                'document_type' => $upload['type'],
                'document_name' => $upload['file']->getClientOriginalName(),
                'file_path' => $path,
                'integrity_hash' => $upload['integrity_hash'],
                'file_size' => $upload['file']->getSize(),
                'mime_type' => $upload['file']->getMimeType(),
                'is_verified' => false,
            ]);
        }
    }

    /**
     * @param  list<string>  $storedPaths
     */
    private function cleanupStoredDocuments(array $storedPaths): void
    {
        if ($storedPaths === []) {
            return;
        }

        try {
            if (! Storage::disk('local')->delete($storedPaths)) {
                Log::error('Gagal membersihkan dokumen setelah pendaftaran terapis gagal.', [
                    'file_paths' => $storedPaths,
                ]);
            }
        } catch (Throwable $cleanupException) {
            Log::error('Gagal membersihkan dokumen setelah pendaftaran terapis gagal.', [
                'file_paths' => $storedPaths,
                'cleanup_error' => $cleanupException->getMessage(),
            ]);
        }
    }
}
