<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces expiring, per-user idempotency for channel write requests.
 */
class EnsureIdempotencyKey
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Validate, scope, and persist the channel idempotency record.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), self::WRITE_METHODS, true)) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || trim($key) === '') {
            return response()->json([
                'message' => 'Idempotency-Key header is required.',
            ], 400);
        }

        $userId = $request->user()?->id;

        if ($userId === null) {
            return $next($request);
        }

        try {
            return DB::transaction(function () use ($request, $next, $userId, $key): Response {
                IdempotencyKey::query()
                    ->where('user_id', $userId)
                    ->where('key', $key)
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', now())
                    ->delete();

                $existing = IdempotencyKey::query()
                    ->where('user_id', $userId)
                    ->where('key', $key)
                    ->where(fn ($query) => $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now()))
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->replay($existing, $request);
                }

                $response = $next($request);
                $decoded = json_decode($response->getContent(), true);
                $payload = is_array($decoded) ? $decoded : ['data' => $response->getContent()];

                IdempotencyKey::query()->create([
                    'user_id' => $userId,
                    'key' => $key,
                    'method' => $request->method(),
                    'path' => $request->getPathInfo(),
                    'status_code' => $response->getStatusCode(),
                    'response' => $payload,
                    'expires_at' => now()->addDay(),
                ]);

                return $response;
            });
        } catch (QueryException $exception) {
            $replayed = IdempotencyKey::query()
                ->where('user_id', $userId)
                ->where('key', $key)
                ->where(fn ($query) => $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now()))
                ->first();

            if ($replayed !== null) {
                return $this->replay($replayed, $request);
            }

            throw $exception;
        }
    }

    /**
     * Replay a stored response, or reject a key reused for a different request.
     */
    private function replay(IdempotencyKey $record, Request $request): Response
    {
        if ($record->method !== $request->method() || $record->path !== $request->getPathInfo()) {
            return response()->json([
                'message' => 'Idempotency key already used for a different request.',
            ], 409);
        }

        return response()->json($record->response, $record->status_code)
            ->header('Idempotent-Replay', 'true');
    }
}
