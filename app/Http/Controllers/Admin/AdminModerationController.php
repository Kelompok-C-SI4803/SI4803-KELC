<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class AdminModerationController extends Controller
{
    /**
     * @param  callable(string): bool  $applyChange
     * @param  array{reason_prefix: string, unchanged: string, success: string}  $messages
     */
    protected function handleModeratedToggle(Request $request, callable $applyChange, array $messages): RedirectResponse
    {
        $prefix = $messages['reason_prefix'];
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => "{$prefix} wajib diisi.",
            'reason.min' => "{$prefix} minimal 5 karakter.",
        ]);

        if (! $applyChange($data['reason'])) {
            return back()->with('error', $messages['unchanged']);
        }

        return back()->with('success', $messages['success']);
    }
}
