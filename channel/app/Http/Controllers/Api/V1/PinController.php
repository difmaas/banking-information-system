<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\PinGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PinController extends Controller
{
    public function show(Request $request, PinGate $gate): JsonResponse
    {
        $user = $request->user();

        return $this->success($this->status($user, $gate));
    }

    public function store(Request $request, PinGate $gate): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, callable $fail) use ($user): void {
                    if (! Hash::check((string) $value, $user->password)) {
                        $fail('Kata sandi saat ini tidak sesuai.');
                    }
                },
            ],
            'pin' => [
                'required',
                'digits:6',
                'confirmed',
                function (string $attribute, mixed $value, callable $fail): void {
                    if (in_array((string) $value, config('pin.weak_pins', []), true)) {
                        $fail('PIN terlalu sederhana. Gunakan kombinasi lain.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'pin.required' => 'PIN transaksi wajib diisi.',
            'pin.digits' => 'PIN transaksi harus 6 digit.',
            'pin.confirmed' => 'Konfirmasi PIN tidak cocok.',
        ]);

        $gate->setPin($user, $validated['pin']);

        return $this->success($this->status($user->refresh(), $gate), 'PIN berhasil dibuat.', 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function status(User $user, PinGate $gate): array
    {
        return [
            'has_pin' => $user->hasPin(),
            'is_locked' => $user->isPinLocked(),
            'remaining_lock_seconds' => $gate->remainingLockSeconds($user),
        ];
    }
}
