<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\AuditTrail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewModerationController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'tampil' => ['nullable', 'in:visible,hidden'],
        ]);

        $reviews = Review::query()
            ->with(['customer', 'therapistProfile.user', 'order'])
            ->when($request->input('tampil') === 'visible', fn ($q) => $q->where('is_visible', true))
            ->when($request->input('tampil') === 'hidden', fn ($q) => $q->where('is_visible', false))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function hide(Request $request, Review $review): RedirectResponse
    {
        return $this->setVisibility($request, $review, false);
    }

    public function show(Request $request, Review $review): RedirectResponse
    {
        return $this->setVisibility($request, $review, true);
    }

    private function setVisibility(Request $request, Review $review, bool $visible): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan moderasi wajib diisi.',
            'reason.min' => 'Alasan moderasi minimal 5 karakter.',
        ]);

        $berhasil = DB::transaction(function () use ($review, $visible, $data) {
            $current = Review::query()->lockForUpdate()->findOrFail($review->id);

            if ($current->is_visible === $visible) {
                return false;
            }

            $old = ['is_visible' => $current->is_visible, 'is_moderated' => $current->is_moderated];

            $current->update(['is_visible' => $visible, 'is_moderated' => true]);

            AuditTrail::record(
                $visible ? 'review.shown' : 'review.hidden',
                'review',
                $current->id,
                $old,
                ['is_visible' => $visible, 'is_moderated' => true, 'reason' => $data['reason']],
            );

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Ulasan ini sudah dalam status tersebut.');
        }

        return back()->with('success', $visible ? 'Ulasan ditampilkan kembali.' : 'Ulasan disembunyikan.');
    }
}
