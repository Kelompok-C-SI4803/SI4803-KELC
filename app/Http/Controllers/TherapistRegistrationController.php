<?php

namespace App\Http\Controllers;

use App\Models\TherapistDocument;
use App\Models\TherapistProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TherapistRegistrationController extends Controller
{
    public function create()
    {
        return view('therapist.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'bio' => ['required', 'string', 'min:20', 'max:2000'],
            'years_of_experience' => ['required', 'integer', 'min:0', 'max:60'],
            'nik' => ['required', 'string', 'digits:16'],
            'document_ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'document_certificate' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'document_ktp.required' => 'KTP atau identitas diri wajib diunggah.',
            'document_certificate.required' => 'Sertifikat keahlian wajib diunggah.',
            'document_ktp.mimes' => 'Format KTP harus PDF, JPG, JPEG, atau PNG.',
            'document_certificate.mimes' => 'Format sertifikat harus PDF, JPG, JPEG, atau PNG.',
            'document_ktp.max' => 'Ukuran file KTP maksimal 5MB.',
            'document_certificate.max' => 'Ukuran file sertifikat maksimal 5MB.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => 'therapist',
            'password' => $data['password'],
        ]);

        $profile = $user->therapistProfile()->create([
            'nik' => $data['nik'],
            'bio' => $data['bio'],
            'years_of_experience' => $data['years_of_experience'],
            'status' => 'pending',
            'is_available' => true,
        ]);

        $fileMap = [
            'document_ktp' => 'ktp',
            'document_certificate' => 'certificate',
        ];

        foreach ($fileMap as $field => $type) {
            $file = $request->file($field);
            $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
            $relativePath = 'documents/' . $profile->id . '/' . $type . '/' . $filename;

            Storage::disk('local')->putFileAs(
                'documents/' . $profile->id . '/' . $type,
                $file,
                $filename
            );

            TherapistDocument::create([
                'therapist_profile_id' => $profile->id,
                'document_type' => $type,
                'document_name' => $file->getClientOriginalName(),
                'file_path' => $relativePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'is_verified' => false,
            ]);
        }

        return redirect()->route('therapist.register')->with('success', 'Pendaftaran terapis berhasil dikirim. Silakan menunggu verifikasi admin.');
    }
}
