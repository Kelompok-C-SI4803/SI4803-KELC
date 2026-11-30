<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditTrail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'role' => ['nullable', 'in:customer,therapist'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $users = User::query()
            ->whereIn('role', ['customer', 'therapist'])
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $kata = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $request->input('q'));

                $q->where(fn ($w) => $w->where('name', 'like', "%{$kata}%")->orWhere('email', 'like', "%{$kata}%"));
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        return $this->setActive($request, $user, false);
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        return $this->setActive($request, $user, true);
    }

    private function setActive(Request $request, User $user, bool $active): RedirectResponse
    {
        abort_if($user->isAdmin(), 403, 'Akun admin tidak dapat diubah dari halaman ini.');

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan wajib diisi.',
            'reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        $berhasil = DB::transaction(function () use ($user, $active, $data) {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);

            if ((bool) $current->is_active === $active) {
                return false;
            }

            $current->update(['is_active' => $active]);

            AuditTrail::record(
                $active ? 'user.activated' : 'user.deactivated',
                'user',
                $current->id,
                ['is_active' => ! $active],
                ['is_active' => $active, 'reason' => $data['reason']],
            );

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Akun ini sudah dalam status tersebut.');
        }

        return back()->with('success', $active ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.');
    }
}
