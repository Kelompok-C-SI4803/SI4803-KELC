<?php

namespace App\Http\Controllers\Therapist;

use App\Services\WithdrawalService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * PBI 27 — Tarik saldo terapis.
 */
class WithdrawalController extends TherapistPortalController
{
    public function create(Request $request): View
    {
        $profile = $this->profile($request);

        return view('therapists.withdrawals.create', [
            'balance' => (float) $profile->balance,
            'providers' => WithdrawalService::PROVIDERS,
            'minAmount' => WithdrawalService::MIN_AMOUNT,
        ]);
    }

    public function store(Request $request, WithdrawalService $service): RedirectResponse
    {
        $profile = $this->profile($request);

        $request->merge([
            'ewallet_number' => preg_replace('/[\s-]+/', '', (string) $request->input('ewallet_number')),
        ]);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:'.WithdrawalService::MIN_AMOUNT, 'max:100000000'],
            'ewallet_provider' => ['required', Rule::in(array_keys(WithdrawalService::PROVIDERS))],
            'ewallet_number' => ['required', 'regex:/^[0-9]{10,15}$/'],
        ], [
            'amount.required' => 'Jumlah penarikan wajib diisi.',
            'amount.integer' => 'Jumlah penarikan harus berupa angka bulat (rupiah).',
            'amount.min' => 'Penarikan minimal Rp '.number_format(WithdrawalService::MIN_AMOUNT, 0, ',', '.').'.',
            'amount.max' => 'Jumlah penarikan terlalu besar.',
            'ewallet_provider.required' => 'Pilih dompet digital tujuan.',
            'ewallet_provider.in' => 'Dompet digital tidak valid.',
            'ewallet_number.required' => 'Nomor e-wallet wajib diisi.',
            'ewallet_number.regex' => 'Nomor e-wallet harus 10 sampai 15 digit angka.',
        ]);

        try {
            $service->request($profile, (int) $data['amount'], $data['ewallet_provider'], $data['ewallet_number']);
        } catch (DomainException $e) {
            return back()->withInput($request->except('ewallet_number'))->with('error', $e->getMessage());
        }

        return redirect()->route('therapist.earnings.index')
            ->with('success', 'Penarikan Rp '.number_format((int) $data['amount'], 0, ',', '.').' ke '.WithdrawalService::PROVIDERS[$data['ewallet_provider']].' berhasil diproses.');
    }
}
