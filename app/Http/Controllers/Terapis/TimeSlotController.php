<?php

namespace App\Http\Controllers\Terapis;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\TimeSlot;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimeSlotController extends Controller
{
    public function update(Request $request, TimeSlot $slot)
    {
        $user = $request->user();

        abort_unless($user && $user->isTherapist(), 403);
        abort_unless((int) $user->therapistProfile?->id === (int) $slot->therapist_profile_id, 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(['available', 'blocked'])],
        ]);

        if ($slot->status === 'booked') {
            return back()->withErrors(['slot' => 'Slot yang sudah dipesan tidak dapat diubah.']);
        }

        if ($slot->slot_date->lt(today())) {
            return back()->withErrors(['slot' => 'Slot pada tanggal yang sudah lewat tidak dapat diubah.']);
        }

        $old = $slot->status;
        $slot->update(['status' => $data['status']]);

        AuditLog::record(
            $data['status'] === 'blocked' ? 'slot.blocked' : 'slot.opened',
            $slot,
            ['status' => $old],
            ['status' => $data['status']]
        );

        return redirect(url()->previous().'#slot-'.$slot->id)->with('status', 'Status slot diperbarui.');
    }
}
