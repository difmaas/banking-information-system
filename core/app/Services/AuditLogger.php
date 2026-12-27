<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(string $action, string $subjectType, int $subjectId, array $meta = [], ?int $userId = null): AuditLog
    {
        $meta['ip'] = request()?->ip();
        $meta['user_agent'] = request()?->userAgent();

        return DB::transaction(function () use ($action, $subjectType, $subjectId, $meta, $userId): AuditLog {
            $previousHash = DB::table('audit_logs')
                ->whereNotNull('hash')
                ->orderByDesc('id')
                ->value('hash');

            $createdAt = now();
            $payload = [
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'meta' => $meta,
                'created_at' => $createdAt->toDateTimeString(),
            ];

            return AuditLog::query()->create([
                ...$payload,
                'created_at' => $createdAt,
                'previous_hash' => $previousHash,
                'hash' => $this->hashEntry($payload, $previousHash),
            ]);
        });
    }

    /**
     * @return array{valid: bool, checked: int, broken_at: ?int}
     */
    public function verifyChain(): array
    {
        $previousHash = null;
        $checked = 0;

        foreach (AuditLog::query()->orderBy('id')->cursor() as $entry) {
            if ($entry->hash === null) {
                continue;
            }

            $checked++;
            $payload = [
                'user_id' => $entry->user_id,
                'action' => $entry->action,
                'subject_type' => $entry->subject_type,
                'subject_id' => (int) $entry->subject_id,
                'meta' => $entry->meta,
                'created_at' => $entry->created_at?->toDateTimeString(),
            ];
            $expected = $this->hashEntry($payload, $entry->previous_hash);

            if ($entry->previous_hash !== $previousHash || ! hash_equals($expected, $entry->hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_at' => $entry->id,
                ];
            }

            $previousHash = $entry->hash;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'broken_at' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hashEntry(array $payload, ?string $previousHash): string
    {
        $meta = $payload['meta'] ?? null;

        if (is_array($meta)) {
            ksort($meta);
        }

        $canonical = implode('|', [
            $payload['user_id'] === null ? '' : (string) $payload['user_id'],
            (string) $payload['action'],
            (string) $payload['subject_type'],
            (string) $payload['subject_id'],
            json_encode($meta, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            (string) ($payload['created_at'] ?? ''),
            $previousHash ?? '',
        ]);

        return hash('sha256', $canonical);
    }
}
