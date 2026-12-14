<?php

namespace App\Http\Controllers\Admin;

use App\Models\Review;
use App\Support\AuditTrail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewModerationController extends AdminModerationController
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
        return $this->handleModeratedToggle(
            $request,
            fn (string $reason) => DB::transaction(function () use ($review, $visible, $reason) {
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
                    ['is_visible' => $visible, 'is_moderated' => true, 'reason' => $reason],
                );

                return true;
            }),
            [
                'reason_prefix' => 'Alasan moderasi',
                'unchanged' => 'Ulasan ini sudah dalam status tersebut.',
                'success' => $visible ? 'Ulasan ditampilkan kembali.' : 'Ulasan disembunyikan.',
            ],
        );
    }
}
