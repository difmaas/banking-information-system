<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class OtpService
{
    public const PURPOSE_LOGIN = 'login';

    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    public const PURPOSE_TRANSACTION = 'transaction';

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function issue(User $user, string $purpose, ?array $payload = null): OtpChallenge
    {
        $ttlMinutes = (int) config('otp.ttl_minutes.'.$purpose, 5);
        $code = $this->generateCode();

        $challenge = DB::transaction(function () use ($user, $purpose, $payload, $ttlMinutes, $code): OtpChallenge {
            OtpChallenge::query()
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return OtpChallenge::query()->create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'purpose' => $purpose,
                'email' => $user->email,
                'code_hash' => Hash::make($code),
                'payload_hash' => $payload === null ? null : $this->payloadHash($payload),
                'attempts' => 0,
                'max_attempts' => (int) config('otp.max_attempts', 5),
                'expires_at' => now()->addMinutes($ttlMinutes),
                'last_sent_at' => now(),
            ]);
        });

        try {
            Mail::to($challenge->email)->send(new OtpCodeMail(
                recipientName: $user->name,
                code: $code,
                purpose: $purpose,
                ttlMinutes: $ttlMinutes,
            ));
        } catch (\Throwable $exception) {
            $challenge->delete();

            throw $exception;
        }

        return $challenge;
    }

    /**
     * @param  array<string, mixed>|null  $expectedPayload
     */
    public function verify(
        OtpChallenge $challenge,
        string $code,
        ?User $user = null,
        ?string $purpose = null,
        ?array $expectedPayload = null,
    ): bool {
        return DB::transaction(function () use ($challenge, $code, $user, $purpose, $expectedPayload): bool {
            $fresh = OtpChallenge::query()->lockForUpdate()->find($challenge->id);

            if ($fresh === null || $fresh->isConsumed() || $fresh->isExpired() || $fresh->isExhausted()) {
                return false;
            }

            if ($purpose !== null && $fresh->purpose !== $purpose) {
                return false;
            }

            if ($user !== null && (int) $fresh->user_id !== (int) $user->id) {
                return false;
            }

            $payloadMatches = $expectedPayload === null
                || hash_equals((string) $fresh->payload_hash, $this->payloadHash($expectedPayload));

            if (! $payloadMatches || ! Hash::check($code, $fresh->code_hash)) {
                $fresh->attempts++;
                if ($fresh->isExhausted()) {
                    $fresh->consumed_at = now();
                }
                $fresh->save();

                return false;
            }

            $fresh->consumed_at = now();
            $fresh->save();

            return true;
        });
    }

    public function latestActive(User $user, string $purpose): ?OtpChallenge
    {
        return OtpChallenge::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('created_at')
            ->first();
    }

    public function activeByEmail(string $email, string $purpose): ?OtpChallenge
    {
        return OtpChallenge::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->latest('created_at')
            ->first();
    }

    public function cooldownRemaining(User $user, string $purpose, ?string $payloadHash = null): int
    {
        $challenge = $this->latestActive($user, $purpose);

        if ($challenge === null || $challenge->last_sent_at === null) {
            return 0;
        }

        if ($payloadHash !== null && ! hash_equals((string) $challenge->payload_hash, $payloadHash)) {
            return 0;
        }

        $availableAt = $challenge->last_sent_at->copy()->addSeconds((int) config('otp.resend_seconds', 60));

        return max(0, $availableAt->getTimestamp() - now()->getTimestamp());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function payloadHash(array $payload): string
    {
        $normalized = $this->normalizePayload($payload);

        return hash('sha256', json_encode($normalized, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(OtpChallenge $challenge): array
    {
        return [
            'challenge_id' => $challenge->id,
            'masked_email' => $this->maskEmail($challenge->email),
            'expires_at' => $challenge->expires_at->toISOString(),
            'resend_after_seconds' => $challenge->last_sent_at === null
                ? 0
                : max(0, $challenge->last_sent_at->copy()
                    ->addSeconds((int) config('otp.resend_seconds', 60))
                    ->getTimestamp() - now()->getTimestamp()),
        ];
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        $local = $parts[0] ?? '';
        $domain = $parts[1] ?? '';
        $prefix = substr($local, 0, min(2, max(1, strlen($local) - 1)));

        return $prefix.'***'.($domain !== '' ? '@'.$domain : '');
    }

    private function generateCode(): string
    {
        $length = max(4, (int) config('otp.length', 6));
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<mixed>  $payload
     * @return array<mixed>
     */
    private function normalizePayload(array $payload): array
    {
        if (! array_is_list($payload)) {
            ksort($payload);
        }

        return array_map(function (mixed $value): mixed {
            if (is_array($value)) {
                return $this->normalizePayload($value);
            }

            if (is_int($value) || is_float($value)) {
                return number_format((float) $value, 2, '.', '');
            }

            if ($value instanceof Carbon) {
                return $value->toISOString();
            }

            return $value;
        }, $payload);
    }
}
