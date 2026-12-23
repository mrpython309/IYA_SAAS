<?php

namespace App\Support;

use App\Models\Screen;
use Illuminate\Database\DatabaseTransactionRecord;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use WeakMap;

class ContentPollCache
{
    private const GENERATION_KEY = 'signage.content-poll.v4.generation';

    private const CONTENT_TABLES = [
        'branches', 'locations', 'zones', 'layouts', 'media', 'playlists',
        'playlist_items', 'screen_assignments', 'schedules', 'schedule_items', 'settings',
    ];

    /** @var WeakMap<DatabaseTransactionRecord, true> */
    private WeakMap $pendingInvalidations;

    /** @var WeakMap<DatabaseTransactionRecord, true> */
    private WeakMap $completedInvalidations;

    public function __construct()
    {
        $this->pendingInvalidations = new WeakMap;
        $this->completedInvalidations = new WeakMap;
    }

    public function key(Screen $screen, string $version): ?string
    {
        if ($this->seconds() <= 0 || DB::transactionLevel() > 0
            || ! preg_match('/\A[0-9a-f]{64}\z/', $version)) {
            return null;
        }

        // These inputs come from the freshly loaded screen. Check-in and
        // pairing timestamps do not influence playback.
        $screenState = $screen->only([
            'status', 'branch_id', 'location_id', 'orientation', 'audio_enabled', 'volume',
            'is_powered_on', 'power_schedule_enabled', 'power_on_time', 'power_off_time',
        ]);
        $screenState['operating'] = $screen->isOperatingNow();

        return 'signage.content-poll.v4.screen.'.$screen->id.'.'.hash('sha256', json_encode($screenState, JSON_THROW_ON_ERROR));
    }

    /** @return array{?string, array{version: string, playback: string, reason: ?string}|null} */
    public function read(?string $key, string $version): array
    {
        if ($key === null) {
            return [null, null];
        }

        $entries = Cache::many([self::GENERATION_KEY, $key]);
        $generation = $entries[self::GENERATION_KEY];
        if ($generation === null) {
            return [Cache::rememberForever(self::GENERATION_KEY, fn () => (string) Str::uuid()), null];
        }

        $cached = $entries[$key];
        $matches = is_array($cached)
            && ($cached['generation'] ?? null) === $generation
            && is_string($cached['version'] ?? null)
            && hash_equals($cached['version'], $version);

        return [$generation, $matches ? $cached : null];
    }

    public function remember(?string $key, ?string $generation, ResolvedPlayback $playback): void
    {
        if ($key === null || $generation === null || ! $playback->cacheableForUnchangedPoll || $playback->activeUntil() !== null) {
            return;
        }

        // Use the generation read before resolving so invalidation also rejects late writes.
        Cache::put($key, [
            'generation' => $generation,
            'version' => $playback->version,
            'playback' => $playback->playback,
            'reason' => $playback->reason,
        ], $this->seconds());
    }

    public function invalidateAfterWrite(QueryExecuted $query): void
    {
        // Listen to writes rather than model events so bulk updates and
        // removals through the query builder also invalidate the version.
        $sql = str_replace([chr(96), '"', '[', ']'], '', ltrim($query->sql));
        if (! preg_match('/^(?:insert(?: or \w+)?(?: ignore)? into|replace into|update|delete from|truncate(?: table)?)\s+([\w.]+)/i', $sql, $matches)) {
            return;
        }

        $table = Str::afterLast($matches[1], '.');
        $table = Str::after($table, $query->connection->getTablePrefix());
        if (! in_array($table, self::CONTENT_TABLES, true)) {
            return;
        }

        // Acknowledgements update the play counter without changing content.
        if ($table === 'screen_assignments'
            && preg_match('/^update\s+[\w.]+\s+set\s+played_count\s*=\s*played_count\s*\+\s*\d+(?:\s*,\s*(?:[\w.]+\.)?updated_at\s*=\s*\?)?\s+where\b/i', $sql)) {
            return;
        }

        $transactions = app('db.transactions')->getPendingTransactions();
        $transaction = $transactions->last(
            fn (DatabaseTransactionRecord $record) => $record->connection === $query->connectionName
        );
        if ($transaction === null) {
            $this->invalidate();

            return;
        }
        if (isset($this->pendingInvalidations[$transaction])) {
            return;
        }

        $root = $transactions->first(
            fn (DatabaseTransactionRecord $record) => $record->connection === $query->connectionName
        );

        // Register on the savepoint that wrote the data. A rollback discards
        // its callback. Committed savepoints share one invalidation at commit.
        $this->pendingInvalidations[$transaction] = true;
        $transaction->addCallback(function () use ($root): void {
            if (! isset($this->completedInvalidations[$root])) {
                $this->invalidate();
                $this->completedInvalidations[$root] = true;
            }
        });
    }

    public function invalidate(): void
    {
        if ($this->seconds() > 0) {
            Cache::forget(self::GENERATION_KEY);
        }
    }

    private function seconds(): int
    {
        return max(0, (int) config('signage.content_poll_cache_seconds'));
    }
}
