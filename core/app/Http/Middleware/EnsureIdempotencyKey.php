<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces atomic, expiring, per-actor idempotency for internal write requests.
 */
class EnsureIdempotencyKey
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * Validate, scope, and persist the idempotency record for a write request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), self::WRITE_METHODS, true)) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || $key === '') {
            return response()->json([
                'message' => 'Idempotency-Key header is required.',
            ], 400);
        }

        $actorId = $request->header('X-Actor-Id');

        if (! is_string($actorId) || $actorId === '') {
            return response()->json([
                'message' => 'X-Actor-Id header is required.',
            ], 400);
        }

        $serviceHeader = $request->header('X-Service-Token');
        $service = is_string($serviceHeader) ? $serviceHeader : '';
        $hashedKey = hash('sha256', $service.'|'.$actorId.'|'.$key);

        try {
            return DB::transaction(function () use ($request, $next, $service, $hashedKey): Response {
                $existing = $this->findRecord($service, $hashedKey);

                if ($existing !== null) {
                    return $this->replay($existing, $request);
                }

                $this->pruneExpired($service, $hashedKey);

                $response = $next($request);
                $decoded = json_decode($response->getContent(), true);
                $payload = is_array($decoded) ? $decoded : ['data' => $response->getContent()];

                IdempotencyKey::query()->create([
                    'service' => $service,
                    'key' => $hashedKey,
                    'method' => $request->method(),
                    'path' => $request->getPathInfo(),
                    'status_code' => $response->getStatusCode(),
                    'response' => $payload,
                    'expires_at' => now()->addDay(),
                ]);

                return $response;
            });
        } catch (QueryException $exception) {
            $replayed = $this->findRecord($service, $hashedKey, false);

            if ($replayed !== null) {
                return $this->replay($replayed, $request);
            }

            throw $exception;
        }
    }

    /**
     * Find an unexpired record, optionally locking the row for the transaction.
     */
    private function findRecord(string $service, string $hashedKey, bool $lock = true): ?IdempotencyKey
    {
        $query = IdempotencyKey::query()
            ->where('service', $service)
            ->where('key', $hashedKey)
            ->where(fn ($builder) => $builder
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));

        return $lock ? $query->lockForUpdate()->first() : $query->first();
    }

    /**
     * Remove an expired record so the unique key can be reused for a new request.
     */
    private function pruneExpired(string $service, string $hashedKey): void
    {
        IdempotencyKey::query()
            ->where('service', $service)
            ->where('key', $hashedKey)
            ->where(fn ($builder) => $builder
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now()))
            ->delete();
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
