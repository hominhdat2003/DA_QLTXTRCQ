<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\BatchEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BatchEventIntegrityService
{
    public function record(Batch $batch, User $actor, array $data, bool $isPublic = true): BatchEvent
    {
        return DB::transaction(function () use ($batch, $actor, $data, $isPublic): BatchEvent {
            $lockedBatch = Batch::query()->lockForUpdate()->findOrFail($batch->id);
            $previousHash = BatchEvent::query()
                ->where('batch_id', $lockedBatch->id)
                ->orderByDesc('id')
                ->value('event_hash');
            $eventAt = Carbon::parse($data['event_at'])->toDateTimeString();
            $recordedAt = now()->toDateTimeString();
            $attributes = [
                'batch_id' => $lockedBatch->id,
                'user_id' => $actor->id,
                'event_type' => $data['event_type'],
                'event_at' => $eventAt,
                'location' => isset($data['location']) ? trim((string) $data['location']) ?: null : null,
                'details' => trim((string) $data['details']),
                'reference_code' => isset($data['reference_code']) ? trim((string) $data['reference_code']) ?: null : null,
                'is_public' => $isPublic,
                'previous_hash' => $previousHash,
            ];
            $eventHash = $this->sign($attributes, $recordedAt);

            $event = new BatchEvent($attributes);
            $event->event_hash = $eventHash;
            $event->created_at = $recordedAt;
            $event->updated_at = $recordedAt;
            $event->save();

            $lockedBatch->update(['event_chain_head' => $eventHash]);

            return $event;
        });
    }

    public function verify(Batch $batch): array
    {
        $previousHash = null;
        $valid = true;
        $events = $batch->events()->reorder('id')->get();

        foreach ($events as $event) {
            $attributes = [
                'batch_id' => $event->batch_id,
                'user_id' => $event->user_id,
                'event_type' => $event->event_type,
                'event_at' => $event->event_at->toDateTimeString(),
                'location' => $event->location,
                'details' => $event->details,
                'reference_code' => $event->reference_code,
                'is_public' => $event->is_public,
                'previous_hash' => $event->previous_hash,
            ];
            $expectedHash = $this->sign($attributes, $event->created_at->toDateTimeString());

            if ($event->previous_hash !== $previousHash || ! hash_equals($expectedHash, $event->event_hash)) {
                $valid = false;
                Log::warning('Traceability event integrity verification failed.', [
                    'batch_id' => $batch->id,
                    'event_id' => $event->id,
                ]);
            }

            $previousHash = $event->event_hash;
        }

        if ($batch->event_chain_head !== $previousHash) {
            $valid = false;
            Log::warning('Traceability event chain head does not match the stored audit log.', [
                'batch_id' => $batch->id,
            ]);
        }

        return [
            'valid' => $valid,
            'event_count' => $events->count(),
            'fingerprint' => $previousHash ? Str::upper(substr($previousHash, 0, 16)) : null,
        ];
    }

    private function sign(array $attributes, string $recordedAt): string
    {
        $payload = [
            'batch_id' => (int) $attributes['batch_id'],
            'user_id' => (int) $attributes['user_id'],
            'event_type' => (string) $attributes['event_type'],
            'event_at' => (string) $attributes['event_at'],
            'location' => $attributes['location'],
            'details' => (string) $attributes['details'],
            'reference_code' => $attributes['reference_code'],
            'is_public' => (bool) $attributes['is_public'],
            'previous_hash' => $attributes['previous_hash'],
            'created_at' => $recordedAt,
        ];
        $json = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $key = (string) config('app.key');

        if ($key === '') {
            throw new \RuntimeException('APP_KEY is required to sign traceability events.');
        }

        return hash_hmac('sha256', $json, $key);
    }
}
