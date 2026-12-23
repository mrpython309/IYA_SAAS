<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Location;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\Schedule;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Support\SettingsStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContentPollCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        $this->artisan('migrate')->assertSuccessful();
    }

    public function test_unchanged_content_skips_playback_queries_until_a_bulk_edit_commits(): void
    {
        config(['cache.default' => 'database']);
        $this->freezeSecond();
        $this->withHeader('X-Player-Source', 'device');
        [$screen, $playlist, $assignment] = $this->assignedScreen();
        $url = '/api/tv/'.$screen->screen_code.'/content';
        $this->withToken($screen->issueToken());
        $version = $this->getJson($url)->assertOk()->assertJsonPath('changed', true)->json('version');
        $poll = $url.'?version='.$version;

        // Ordinary acknowledgements should not invalidate the version.
        $this->postJson('/api/tv/'.$screen->screen_code.'/acknowledge', [
            'assignment_id' => $assignment->id,
            'status' => 'playing',
        ])->assertOk();

        $fresh = $this->getJson($poll)->assertOk()->assertJsonPath('changed', false)->json();
        $this->travel(3)->seconds();

        DB::enableQueryLog();
        try {
            $cached = $this->getJson($poll)->assertOk()->assertJsonMissingPath('playlist')->assertHeader('Cache-Control', 'no-store, private')->json();
            $log = DB::getQueryLog();
            $queries = array_column($log, 'query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertEmpty(array_filter($queries, fn (string $sql) => preg_match('/\b(playlist_items|screen_assignments)\b/i', $sql)));
        $pollCacheReads = array_values(array_filter($log, fn (array $query) =>
            str_starts_with(strtolower($query['query']), 'select')
            && collect($query['bindings'])->contains(fn ($binding) => str_contains((string) $binding, 'signage.content-poll.'))
        ));
        $this->assertCount(1, $pollCacheReads);
        $this->assertCount(2, $pollCacheReads[0]['bindings']);
        $this->assertNotSame($fresh['server_time'], $cached['server_time']);
        unset($fresh['server_time'], $cached['server_time']);
        $this->assertSame($fresh, $cached);
        $this->assertEquals(now(), $screen->fresh()->last_seen_at);

        DB::transaction(fn () => DB::table('playlist_items')->where('playlist_id', $playlist->id)->update(['duration_seconds' => 25]));
        $this->getJson($poll)
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('playlist.items.0.duration_seconds', 25);
    }

    public function test_bulk_writes_invalidate_once_after_commit_and_skip_rolled_back_writes(): void
    {
        config(['cache.default' => 'database']);
        [, $playlist] = $this->assignedScreen();
        $edit = fn (int $duration) => DB::table('playlist_items')
            ->where('playlist_id', $playlist->id)->update(['duration_seconds' => $duration]);

        DB::enableQueryLog();
        try {
            $invalidations = fn () => count(array_filter(
                DB::getQueryLog(),
                static fn (array $query) => str_starts_with(strtolower($query['query']), 'delete')
                    && str_ends_with((string) ($query['bindings'][0] ?? ''), 'signage.content-poll.v4.generation')
            ));

            DB::transaction(function () use ($edit): void {
                DB::beginTransaction();
                $edit(20);
                DB::rollBack();
            });
            $this->assertSame(0, $invalidations());

            DB::transaction(function () use ($edit, $invalidations): void {
                $edit(21);
                $edit(22);
                DB::transaction(fn () => $edit(23));
                DB::transaction(fn () => $edit(24));
                $this->assertSame(0, $invalidations());
            });
            $this->assertSame(1, $invalidations());

            DB::transaction(fn () => $edit(25));
            $this->assertSame(2, $invalidations());
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_content_keeps_following_power_and_playback_schedule_boundaries(): void
    {
        config(['cache.default' => 'database']);
        $this->travelTo(now()->setTime(11, 59, 55));
        [$screen, $playlist, $assignment] = $this->assignedScreen();
        $screen->update([
            'power_schedule_enabled' => true,
            'power_on_time' => '06:00',
            'power_off_time' => '12:00',
        ]);
        $url = '/api/tv/'.$screen->screen_code.'/content';
        $this->withToken($screen->issueToken());
        $version = $this->getJson($url)->assertOk()->assertJsonPath('playback', 'playing')->json('version');
        $this->getJson($url.'?version='.$version)->assertOk()->assertJsonPath('changed', false);

        $this->travel(5)->seconds();
        $this->getJson($url.'?version='.$version)->assertOk()->assertJsonPath('changed', true)->assertJsonPath('playback', 'standby');

        $screen->update(['power_schedule_enabled' => false]);
        $schedule = Schedule::query()->create([
            'name' => 'Timed playback',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'start_time' => '12:00',
            'end_time' => '12:01',
            'repeat' => 'once',
            'status' => Schedule::ACTIVE,
        ]);
        $assignment->update(['schedule_id' => $schedule->id]);
        $version = $this->getJson($url)->assertOk()->assertJsonPath('playback', 'playing')->json('version');

        $this->travelTo(now()->setTime(12, 0, 58));
        DB::enableQueryLog();
        try {
            $this->getJson($url.'?version='.$version)->assertOk()->assertJsonPath('changed', false);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertNotEmpty(array_filter(
            $queries,
            static fn (array $query) => str_contains($query['query'], 'screen_assignments')
        ));
        $this->travel(4)->seconds();
        $this->getJson($url.'?version='.$version)->assertOk()->assertJsonPath('changed', true)->assertJsonPath('playback', 'empty');
    }

    public function test_default_playlist_change_invalidates_the_cached_response(): void
    {
        [$screen, $playlist] = $this->assignedScreen();
        $default = Playlist::query()->create(['name' => 'Default']);
        $default->items()->create([
            'media_id' => $playlist->items()->firstOrFail()->media_id,
            'display_order' => 0,
            'duration_seconds' => 20,
        ]);
        $url = '/api/tv/'.$screen->screen_code.'/content';
        $this->withToken($screen->issueToken());
        $version = $this->getJson($url)->assertOk()->json('version');
        $poll = $url.'?version='.$version;
        $this->getJson($poll)->assertOk()->assertJsonPath('changed', false);
        SettingsStore::set('default_playlist_id', $default->id);
        $this->getJson($poll)->assertOk()->assertJsonPath('changed', true);
    }

    public function test_media_edit_invalidates_warm_content_without_changing_the_version_format(): void
    {
        $this->freezeSecond();
        [$screen, $playlist] = $this->assignedScreen();
        $media = $playlist->items()->firstOrFail()->media;
        $url = '/api/tv/'.$screen->screen_code.'/content';
        $this->withToken($screen->issueToken());
        $version = $this->getJson($url)->assertOk()->json('version');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $version);
        $poll = $url.'?version='.$version;
        $this->getJson($poll)->assertOk()->assertJsonPath('changed', false);
        $this->getJson($poll)->assertOk()->assertJsonPath('changed', false);

        $this->travel(1)->seconds();
        $media->update(['name' => 'Updated image']);
        $updated = $this->getJson($poll)->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('playlist.items.0.name', 'Updated image')
            ->json('version');
        $this->assertNotSame($version, $updated);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $updated);
    }

    private function assignedScreen(): array
    {
        $branch = Branch::query()->create(['branch_code' => 'CACHE', 'branch_name' => 'Cache Test']);
        $location = Location::query()->create([
            'branch_id' => $branch->id,
            'location_code' => 'MAIN',
            'location_name' => 'Main',
        ]);
        $screen = Screen::query()->create([
            'screen_code' => 'CACHE-01',
            'screen_name' => 'Cache Test',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'pairing_code' => '8432',
        ]);
        $media = Media::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Test image',
            'type' => 'image',
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'file_path' => 'media/test.jpg',
            'file_size' => 100,
        ]);
        $playlist = Playlist::query()->create(['name' => 'Cache test playlist']);
        $playlist->items()->create(['media_id' => $media->id, 'display_order' => 0, 'duration_seconds' => 10]);
        $assignment = ScreenAssignment::query()->create([
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $playlist->id,
            'published_at' => now(),
        ]);

        return [$screen, $playlist, $assignment];
    }
}
