<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\CoreGateway;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanPaymentController extends Controller
{
    public function payoffQuote(Request $request, CoreGateway $core, int $loan): JsonResponse
    {
        return $this->success($core->getCustomerLoanPayoffQuote($request->user()->id, $loan));
    }

    public function requestPaymentOtp(Request $request, OtpService $otp, int $loan): JsonResponse
    {
        $validated = $request->validate(
            $this->paymentRules(withOtp: false),
            $this->paymentMessages(withOtp: false),
        );

        return $this->issueTransactionOtp(
            $request->user(),
            $otp,
            $this->paymentPayload($loan, $validated),
        );
    }

    public function store(Request $request, CoreGateway $core, OtpService $otp, int $loan): JsonResponse
    {
        $validated = $request->validate(
            $this->paymentRules(withOtp: true),
            $this->paymentMessages(withOtp: true),
        );

        $otpError = $this->verifyTransactionOtp(
            $request->user(),
            $otp,
            $validated,
            $this->paymentPayload($loan, $validated),
        );

        if ($otpError !== null) {
            return $otpError;
        }

        return $this->success(
            $core->payCustomerLoan($request->user()->id, $loan, $this->paymentCorePayload($validated)),
            'Pembayaran berhasil.',
            201,
        );
    }

    public function requestPayoffOtp(Request $request, OtpService $otp, int $loan): JsonResponse
    {
        return $this->issueTransactionOtp(
            $request->user(),
            $otp,
            ['mode' => 'payoff', 'loan_id' => $loan],
        );
    }

    public function payoff(Request $request, CoreGateway $core, OtpService $otp, int $loan): JsonResponse
    {
        $validated = $request->validate([
            'otp_challenge_id' => ['required', 'uuid'],
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_challenge_id.required' => 'Sesi verifikasi tidak valid.',
            'otp_challenge_id.uuid' => 'Sesi verifikasi tidak valid.',
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ]);

        $otpError = $this->verifyTransactionOtp(
            $request->user(),
            $otp,
            $validated,
            ['mode' => 'payoff', 'loan_id' => $loan],
        );

        if ($otpError !== null) {
            return $otpError;
        }

        return $this->success(
            $core->payoffCustomerLoan($request->user()->id, $loan),
            'Pelunasan berhasil.',
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function paymentRules(bool $withOtp): array
    {
        $rules = [
            'installment_id' => ['nullable', 'integer', 'min:1'],
            'installment_ids' => ['nullable', 'array', 'min:1'],
            'installment_ids.*' => ['integer', 'min:1', 'distinct'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ];

        if ($withOtp) {
            $rules['otp_challenge_id'] = ['required', 'uuid'];
            $rules['otp_code'] = ['required', 'digits:6'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private function paymentMessages(bool $withOtp): array
    {
        $messages = [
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
        ];

        if ($withOtp) {
            $messages['otp_challenge_id.required'] = 'Sesi verifikasi tidak valid.';
            $messages['otp_challenge_id.uuid'] = 'Sesi verifikasi tidak valid.';
            $messages['otp_code.required'] = 'Kode OTP wajib diisi.';
            $messages['otp_code.digits'] = 'Kode OTP harus 6 digit.';
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function paymentPayload(int $loan, array $validated): array
    {
        $payload = [
            'mode' => 'payment',
            'loan_id' => $loan,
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

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function paymentCorePayload(array $validated): array
    {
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

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function issueTransactionOtp(User $user, OtpService $otp, array $payload): JsonResponse
    {
        $payloadHash = $otp->payloadHash($payload);
        $wait = $otp->cooldownRemaining($user, OtpService::PURPOSE_TRANSACTION, $payloadHash);

        if ($wait > 0) {
            return $this->error('Tunggu '.$wait.' detik sebelum mengirim ulang kode.', 429, [
                'otp_code' => ['Tunggu '.$wait.' detik sebelum mengirim ulang kode.'],
            ]);
        }

        try {
            $challenge = $otp->issue($user, OtpService::PURPOSE_TRANSACTION, $payload);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->error('Gagal mengirim kode OTP. Silakan coba lagi.', 503);
        }

        return $this->success($otp->describe($challenge), 'Kode OTP telah dikirim ke email Anda.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, mixed>  $payload
     */
    private function verifyTransactionOtp(
        User $user,
        OtpService $otp,
        array $validated,
        array $payload,
    ): ?JsonResponse {
        $challenge = OtpChallenge::query()->find($validated['otp_challenge_id']);

        if (
            $challenge === null
            || $challenge->purpose !== OtpService::PURPOSE_TRANSACTION
            || ! $otp->verify(
                $challenge,
                (string) $validated['otp_code'],
                $user,
                OtpService::PURPOSE_TRANSACTION,
                $payload,
            )
        ) {
            return $this->error('Kode OTP tidak valid atau sudah kedaluwarsa.', 422, [
                'otp_code' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        return null;
    }
}
