<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\CoreGateway;
use App\Models\User;
use App\Services\PinGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanPaymentController extends Controller
{
    public function payoffQuote(Request $request, CoreGateway $core, int $loan): JsonResponse
    {
        return $this->success($core->getCustomerLoanPayoffQuote($request->user()->id, $loan));
    }

    public function store(Request $request, CoreGateway $core, PinGate $gate, int $loan): JsonResponse
    {
        $validated = $request->validate([
            'installment_id' => ['nullable', 'integer', 'min:1'],
            'installment_ids' => ['nullable', 'array', 'min:1'],
            'installment_ids.*' => ['integer', 'min:1', 'distinct'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'pin' => ['required', 'digits:6'],
        ], [
            'installment_id.integer' => 'Angsuran tidak valid.',
            'installment_id.min' => 'Angsuran tidak valid.',
            'installment_ids.array' => 'Pilihan angsuran tidak valid.',
            'installment_ids.min' => 'Pilih minimal satu angsuran.',
            'installment_ids.*.integer' => 'Pilihan angsuran tidak valid.',
            'installment_ids.*.min' => 'Pilihan angsuran tidak valid.',
            'installment_ids.*.distinct' => 'Pilihan angsuran tidak boleh duplikat.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.numeric' => 'Nominal pembayaran harus berupa angka.',
            'amount.min' => 'Nominal pembayaran harus lebih dari nol.',
            'pin.required' => 'PIN transaksi wajib diisi.',
            'pin.digits' => 'PIN transaksi harus 6 digit.',
        ]);

        $pinError = $this->verifyPin($request, $gate, (string) $validated['pin']);

        if ($pinError !== null) {
            return $pinError;
        }

        $payload = [
            'amount' => (float) $validated['amount'],
        ];

        if (! empty($validated['installment_ids'])) {
            $payload['installment_ids'] = array_values(array_map(
                static fn (mixed $id): int => (int) $id,
                $validated['installment_ids'],
            ));
        } elseif (isset($validated['installment_id'])) {
            $payload['installment_id'] = (int) $validated['installment_id'];
        }

        return $this->success(
            $core->payCustomerLoan($request->user()->id, $loan, $payload),
            'Pembayaran berhasil.',
            201,
        );
    }

    public function payoff(Request $request, CoreGateway $core, PinGate $gate, int $loan): JsonResponse
    {
        $validated = $request->validate([
            'pin' => ['required', 'digits:6'],
        ], [
            'pin.required' => 'PIN transaksi wajib diisi.',
            'pin.digits' => 'PIN transaksi harus 6 digit.',
        ]);

        $pinError = $this->verifyPin($request, $gate, (string) $validated['pin']);

        if ($pinError !== null) {
            return $pinError;
        }

        return $this->success(
            $core->payoffCustomerLoan($request->user()->id, $loan),
            'Pelunasan berhasil.',
        );
    }

    private function verifyPin(Request $request, PinGate $gate, string $pin): ?JsonResponse
    {
        $user = $request->user();

        if (! $user->hasPin()) {
            return $this->error('PIN transaksi belum dibuat.', 409, [
                'pin' => ['PIN transaksi belum dibuat.'],
            ]);
        }

        if ($user->isPinLocked()) {
            return $this->lockedResponse($gate, $user);
        }

        if (! $gate->verify($user, $pin)) {
            $user->refresh();

            if ($user->isPinLocked()) {
                return $this->lockedResponse($gate, $user);
            }

            return $this->error('PIN tidak valid.', 422, [
                'pin' => ['PIN tidak valid.'],
            ]);
        }

        return null;
    }

    private function lockedResponse(PinGate $gate, User $user): JsonResponse
    {
        $minutes = max(1, (int) ceil($gate->remainingLockSeconds($user) / 60));
        $message = 'PIN terkunci sementara. Coba lagi dalam '.$minutes.' menit.';

        return $this->error($message, 423, [
            'pin' => [$message],
        ]);
    }
}
