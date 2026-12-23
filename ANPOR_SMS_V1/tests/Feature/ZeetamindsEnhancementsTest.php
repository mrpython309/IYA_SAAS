<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Location;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\Role;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Models\User;
use App\Services\AssignmentPublisher;
use App\Services\ContentResolver;
use App\Support\SettingsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ZeetamindsEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::query()->create(['name' => 'Super Admin', 'slug' => 'super-admin']);
        $permission = \App\Models\Permission::query()->create(['name' => 'All', 'slug' => 'all', 'group' => 'All']);
        // Grant all permissions dynamically
        \App\Models\Permission::query()->updateOrCreate(['slug' => 'dashboard.view'], ['name' => 'View dashboard', 'group' => 'Dashboard']);
        \App\Models\Permission::query()->updateOrCreate(['slug' => 'screens.view'], ['name' => 'View screens', 'group' => 'Screens']);
        \App\Models\Permission::query()->updateOrCreate(['slug' => 'screens.manage'], ['name' => 'Manage screens', 'group' => 'Screens']);
        \App\Models\Permission::query()->updateOrCreate(['slug' => 'assignments.view'], ['name' => 'View assignments', 'group' => 'Assignments']);
        \App\Models\Permission::query()->updateOrCreate(['slug' => 'assignments.manage'], ['name' => 'Manage assignments', 'group' => 'Assignments']);

        $role->permissions()->sync(\App\Models\Permission::pluck('id'));

        return User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@test.local',
            'password' => 'password',
            'role_id' => $role->id,
            'status' => User::ACTIVE,
        ]);
    }

    private function sampleSetup(): array
    {
        $branch = Branch::query()->create(['branch_name' => 'Coimbatore Main', 'branch_code' => 'CMN', 'status' => 'active']);
        $location = Location::query()->create(['branch_id' => $branch->id, 'location_name' => 'Restaurant Area', 'location_code' => 'CMN-RES', 'status' => 'active']);
        $screen = Screen::query()->create([
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_code' => 'CMN - RES - 01',
            'screen_name' => 'Dining Display 1',
            'device_type' => 'Android Smart TV',
            'orientation' => 'landscape',
            'status' => 'active',
            'pairing_code' => 'PAIR12',
            'last_seen_at' => now(),
        ]);

        return [$branch, $location, $screen];
    }

    public function test_spaced_screen_codes_can_be_saved_and_used_by_the_tv_player(): void
    {
        [$branch, $location, $screen] = $this->sampleSetup();
        $this->actingAs($this->admin());
        $details = [
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_name' => 'TV4',
            'device_type' => 'Android Smart TV',
            'orientation' => 'landscape',
            'status' => 'active',
        ];

        $this->put(route('screens.update', $screen), $details + ['screen_code' => 'PRZ - TV 4'])
            ->assertRedirect(route('screens.index'))
            ->assertSessionHasNoErrors();
        $this->assertSame('PRZ - TV 4', $screen->refresh()->screen_code);
        $this->assertSame('PAIR12', $screen->pairing_code);

        $this->get(route('tv.display', ['screenCode' => $screen->screen_code, 'preview' => 1]))
            ->assertOk()
            ->assertViewHas('boot', fn (array $boot) => $boot['known'] && $boot['screenCode'] === 'PRZ - TV 4');

        $token = $this->postJson('/api/tv/register', [
            'screen_code' => $screen->screen_code,
            'pairing_code' => $screen->pairing_code,
        ])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/tv/'.rawurlencode($screen->screen_code).'/content')->assertOk();

        foreach (['prz - tv 4', 'PRZ / TV 4'] as $invalidCode) {
            $this->post(route('screens.store'), $details + ['screen_code' => $invalidCode])
                ->assertSessionHasErrors('screen_code');
        }
    }

    public function test_live_status_sort_applies_before_pagination_and_keeps_the_search(): void
    {
        $this->freezeSecond();
        SettingsStore::set('offline_after_seconds', 15);
        $this->actingAs($this->admin());
        [, , $screen] = $this->sampleSetup();
        $attributes = $screen->only(['branch_id', 'location_id', 'device_type', 'status', 'orientation']);

        foreach (range(1, 15) as $number) {
            Screen::query()->create($attributes + [
                'screen_code' => sprintf('A-%02d', $number),
                'screen_name' => 'Sortable Display',
                'pairing_code' => (string) (1000 + $number),
                'last_seen_at' => $number === 1 ? null : now()->subMinute(),
            ]);
        }
        $native = Screen::query()->create($attributes + [
            'screen_code' => 'Z-NATIVE',
            'screen_name' => 'Sortable Native Display',
            'pairing_code' => '2000',
            'last_seen_at' => now()->subSeconds(20),
        ]);
        \App\Support\PlayerPresence::mayReport(\Illuminate\Http\Request::create('/', server: ['HTTP_X_PLAYER_SOURCE' => 'device']), $native);

        $search = ['q' => 'Sortable'];
        $this->get(route('screens.index', $search))
            ->assertOk()
            ->assertViewHas('screens', fn ($screens) => $screens->first()->screen_code === 'A-01')
            ->assertSee(e(route('screens.index', $search + ['live_order' => 'live'])), false);

        $this->get(route('screens.index', $search + ['live_order' => 'live', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('screens', fn ($screens) => $screens->first()->screen_code === 'A-15')
            ->assertSee(e(route('screens.index', $search + ['live_order' => 'offline'])), false);

        $this->get(route('screens.index', $search + ['live_order' => 'live']))
            ->assertOk()
            ->assertViewHas('screens', fn ($screens) => $screens->first()->is($native) && $screens->first()->isOnline());

        $this->get(route('screens.index', $search + ['live_order' => 'offline']))
            ->assertOk()
            ->assertViewHas('screens', fn ($screens) => $screens->first()->screen_code === 'A-01' && ! $screens->contains($native))
            ->assertSee(e(route('screens.index', $search + ['live_order' => 'offline', 'page' => 2])), false);

        $this->get(route('screens.index', $search + ['live_order' => 'offline', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('screens', fn ($screens) => $screens->first()->is($native));
    }

    private function createMedia(string $name, string $type = 'video'): Media
    {
        return Media::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'type' => $type,
            'mime_type' => $type === 'video' ? 'video/mp4' : 'image/jpeg',
            'disk' => 'public',
            'file_path' => 'media/test.mp4',
            'file_size' => 1024 * 1024 * 5,
            'duration_seconds' => $type === 'video' ? 30 : null,
            'status' => 'active',
        ]);
    }

    private function createPlaylist(string $name, array $mediaItems): Playlist
    {
        $playlist = Playlist::query()->create([
            'name' => $name,
            'status' => 'active',
            'is_direct' => false,
        ]);

        foreach ($mediaItems as $idx => $m) {
            $playlist->items()->create([
                'media_id' => $m->id,
                'display_order' => $idx + 1,
                'duration_seconds' => $m->duration_seconds ?? 10,
            ]);
        }

        return $playlist;
    }

    public function test_dashboard_renders_with_linked_cards_and_zeetaminds_widgets(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();

        $response = $this->get('/dashboard');
        $response->assertOk();
        $response->assertSee('Display Status');
        $response->assertSee('Live Status');
        $response->assertSee('Publish Status');
        $response->assertSee('CMN - RES - 01');
        $response->assertSee('Playlists');
        $response->assertSee('Media');
        $response->assertSee('Schedules');
        $response->assertSee('Branch & Zone Display Map', false);
        $response->assertSee('gmap-embed-frame');
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $card = $xpath->query('//a[@title="View All Displays" and contains(concat(" ", normalize-space(@class), " "), " stat-link ")]')->item(0);
        $this->assertNotNull($card);
        $this->assertSame(route('screens.index'), $card->getAttribute('href'));
    }

    public function test_displays_screen_assignment_renders_master_detail_ui(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();

        $response = $this->get('/assignments');
        $response->assertOk();
        $response->assertSee('CMN - RES - 01');
        $response->assertSee('Target / Screen');
        $response->assertSee('Assigned Playlist / Media');
        $response->assertSee('Timing & Schedule', false);
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $form = $xpath->query('//form[@id="sa-publish-form"]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame(route('assignments.store'), $form->getAttribute('action'));
        $this->assertSame('POST', strtoupper($form->getAttribute('method')));
        $this->assertNotNull($xpath->query('.//input[@name="playlist_id"]', $form)->item(0));
        $this->assertNotNull($xpath->query('.//input[@name="timing_mode" and @value="scheduled"]', $form)->item(0));
    }

    public function test_new_video_assignment_interleaves_with_default_playlist_without_replacing_it(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();

        // 1. Create Default Playlist
        $defItem1 = $this->createMedia('Default Promo 1.mp4', 'video');
        $defItem2 = $this->createMedia('Default Menu 2.jpeg', 'image');
        $defaultPlaylist = $this->createPlaylist('NIT-DEFAULT - SWEET', [$defItem1, $defItem2]);
        SettingsStore::set('default_playlist_id', (string) $defaultPlaylist->id);

        $resolver = app(ContentResolver::class);
        $initialPlayback = $resolver->resolve($screen);

        $this->assertSame($defaultPlaylist->id, $initialPlayback->playlist->id);

        // 2. User assigns a new video with rule 'interleave_with_default'
        $newVideo = $this->createMedia('New Special Offer Video.mp4', 'video');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'media_id' => $newVideo->id,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
        ]);

        // 3. Resolve playback: Default playlist is NOT replaced or stopped!
        $resolved = $resolver->resolve($screen->fresh());

        $this->assertTrue($resolved->defaultPlaylist !== null);
        $this->assertSame($defaultPlaylist->id, $resolved->defaultPlaylist->id);
        $this->assertSame(ScreenAssignment::RULE_INTERLEAVE, $resolved->playbackRule);

        // 4. Verify payload contains both the new video AND the default playlist items
        $payload = $resolved->toContentArray($screen, $resolver);
        $this->assertTrue($payload['playlist']['is_composite']);
        $this->assertSame('NIT-DEFAULT - SWEET', $payload['playlist']['default_playlist_name']);

        $items = $payload['playlist']['items'];
        $this->assertCount(3, $items); // default, new video, remaining default
        $this->assertSame($defItem1->id, $items[0]['media_id']);
        $this->assertTrue($items[0]['is_default_playlist']);
        $this->assertSame($newVideo->id, $items[1]['media_id']);
        $this->assertTrue($items[1]['is_assigned_video']);
        $this->assertSame($defItem2->id, $items[2]['media_id']);
        $this->assertTrue($items[2]['is_default_playlist']);
    }

    public function test_breakfast_window_weaves_into_the_default_loop_then_drops_out(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();
        $defaultMedia = [];
        foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $name) {
            $defaultMedia[] = $this->createMedia($name.'.mp4', 'video');
        }
        $defaultPlaylist = $this->createPlaylist('Default day', $defaultMedia);
        $breakfast = $this->createPlaylist('Breakfast', [
            $this->createMedia('x.mp4', 'video'),
            $this->createMedia('y.mp4', 'video'),
        ]);

        $publisher = app(AssignmentPublisher::class);
        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $defaultPlaylist->id,
        ]);
        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $breakfast->id,
            'schedule_name' => 'Breakfast',
            'start_date' => now()->toDateString(),
            'start_time' => '06:00',
            'end_time' => '10:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(5, 30));
        $before = $resolver->resolve($screen->fresh())->toContentArray($screen, $resolver);
        $this->assertSame(['a.mp4', 'b.mp4', 'c.mp4', 'd.mp4', 'e.mp4', 'f.mp4'], array_column($before['playlist']['items'], 'name'));
        $this->assertSame('06:00:00', \Illuminate\Support\Carbon::parse($before['active_until'])->format('H:i:s'));

        $this->travelTo(now()->setTime(7, 0));
        $during = $resolver->resolve($screen->fresh())->toContentArray($screen, $resolver);
        $this->assertSame(
            ['a.mp4', 'x.mp4', 'b.mp4', 'y.mp4', 'c.mp4', 'd.mp4', 'e.mp4', 'f.mp4'],
            array_column($during['playlist']['items'], 'name')
        );
        $this->assertSame('10:00:01', \Illuminate\Support\Carbon::parse($during['active_until'])->format('H:i:s'));

        $this->travelTo(now()->setTime(10, 1));
        $after = $resolver->resolve($screen->fresh())->toContentArray($screen, $resolver);
        $this->assertSame(['a.mp4', 'b.mp4', 'c.mp4', 'd.mp4', 'e.mp4', 'f.mp4'], array_column($after['playlist']['items'], 'name'));
        $this->assertFalse($after['playlist']['is_composite']);
    }

    public function test_schedule_default_playlist_weaves_with_its_breakfast_slot(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->sampleSetup();
        $defaultMedia = [];
        foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $name) {
            $defaultMedia[] = $this->createMedia($name.'.mp4', 'video');
        }
        $defaultPlaylist = $this->createPlaylist('Default day', $defaultMedia);
        $breakfast = $this->createPlaylist('Breakfast', [
            $this->createMedia('x.mp4', 'video'),
            $this->createMedia('y.mp4', 'video'),
        ]);

        $schedule = \App\Models\Schedule::query()->create([
            'name' => 'Daypart',
            'default_playlist_id' => $defaultPlaylist->id,
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $schedule->items()->create([
            'playlist_id' => $breakfast->id,
            'name' => 'Breakfast',
            'start_time' => '06:00:00',
            'end_time' => '10:00:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $defaultPlaylist->id,
            'schedule_id' => $schedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(5, 30));
        $before = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['a.mp4', 'b.mp4', 'c.mp4', 'd.mp4', 'e.mp4', 'f.mp4'], array_column($before['items'], 'name'));

        $this->travelTo(now()->setTime(7, 0));
        $during = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(
            ['a.mp4', 'x.mp4', 'b.mp4', 'y.mp4', 'c.mp4', 'd.mp4', 'e.mp4', 'f.mp4'],
            array_column($during['items'], 'name')
        );

        $this->travelTo(now()->setTime(10, 1));
        $after = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['a.mp4', 'b.mp4', 'c.mp4', 'd.mp4', 'e.mp4', 'f.mp4'], array_column($after['items'], 'name'));
    }

    public function test_priority_video_playback_returns_to_default_playlist_when_finished(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();

        // 1. Create Default Playlist
        $defItem1 = $this->createMedia('Default Welcome.mp4', 'video');
        $defaultPlaylist = $this->createPlaylist('NIT.RESTAURANT', [$defItem1]);
        SettingsStore::set('default_playlist_id', (string) $defaultPlaylist->id);

        // 2. Assign priority video with 'play_once_then_default'
        $priorityVideo = $this->createMedia('Breaking Notice.mp4', 'video');
        $publisher = app(AssignmentPublisher::class);

        $created = $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'media_id' => $priorityVideo->id,
            'playback_rule' => ScreenAssignment::RULE_PLAY_ONCE,
        ]);

        $assignment = $created[0];
        $this->assertSame(ScreenAssignment::RULE_PLAY_ONCE, $assignment->playback_rule);

        $resolver = app(ContentResolver::class);
        $resolved = $resolver->resolve($screen->fresh());
        $this->assertSame(ScreenAssignment::RULE_PLAY_ONCE, $resolved->playbackRule);

        // 3. Screen completes the video and acknowledges to server
        $token = $screen->issueToken();
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/tv/'.$screen->screen_code.'/acknowledge', [
                'assignment_id' => $assignment->id,
                'media_id' => $priorityVideo->id,
                'status' => 'completed',
            ]);

        $response->assertOk();

        // 4. Check assignment is marked completed/inactive
        $assignment->refresh();
        $this->assertNotNull($assignment->completed_at);
        $this->assertSame(ScreenAssignment::INACTIVE, $assignment->status);

        // 5. Playback returns cleanly to default playlist
        $returnedPlayback = $resolver->resolve($screen->fresh());
        $this->assertSame($defaultPlaylist->id, $returnedPlayback->playlist->id);
        $this->assertNull($returnedPlayback->defaultPlaylist); // Pure default playlist active
    }

    public function test_add_schedule_page_splits_calendar_and_default_playlist_panel(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->get(route('schedules.create'))
            ->assertOk()
            ->assertSee('Items in schedule')
            ->assertSee('ADD DEFAULT PLAYLIST')
            ->assertSee('Click to add Default Playlist')
            ->assertSee('Untitled Schedule')
            ->assertSee('Default Schedule 1');
    }

    public function test_display_panel_shows_running_schedule_and_media_sequence(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();
        $screen->update(['screen_name' => 'CMN - LAN - DISPLAY']);

        $first = $this->createMedia('Chat Menu.mp4');
        $second = $this->createMedia('Lunch Board.mp4');
        $first->update(['duration_seconds' => 20]);
        $second->update(['duration_seconds' => 20]);
        $playlist = $this->createPlaylist('CMN - LAN - MENU', [$first, $second]);

        $schedule = \App\Models\Schedule::query()->create([
            'name' => 'CMN_LAN_CHAT',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $schedule->items()->create([
            'playlist_id' => $playlist->id,
            'name' => 'Chat window',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $playlist->id,
            'schedule_id' => $schedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);
        $screen->forceFill(['last_media_id' => $second->id])->save();

        $this->get(route('screens.index'))
            ->assertOk()
            ->assertSee('Replace Schedule')
            ->assertSee('Edit Schedule')
            ->assertSee('Show media sequence');

        $this->travelTo('2026-10-22 16:15:30');

        $live = $this->getJson(route('screens.playback', $screen).'?limit=20');
        $live->assertOk()
            ->assertJsonPath('schedule_name', 'CMN_LAN_CHAT')
            ->assertJsonPath('media_name', 'Lunch Board.mp4')
            ->assertJsonPath('display_name', 'CMN - LAN - DISPLAY')
            ->assertJsonPath('items.0.name', 'Lunch Board.mp4')
            ->assertJsonPath('items.0.starts_at', '16:15:30')
            ->assertJsonPath('items.1.name', 'Chat Menu.mp4')
            ->assertJsonPath('items.1.starts_at', '16:15:50')
            ->assertJsonPath('from_index', 1)
            ->assertJsonPath('to_index', 20)
            ->assertJsonPath('timespan', '16:15:30 - 16:22:10');

        $this->getJson(route('screens.playback', $screen).'?offset=20&limit=1')
            ->assertOk()
            ->assertJsonPath('items.0.starts_at', '16:22:10')
            ->assertJsonPath('from_index', 21);

        $this->getJson(route('screens.playback', $screen).'?at=2026-10-22%2010:00:00&limit=2')
            ->assertOk()
            ->assertJsonPath('items.0.name', 'Chat Menu.mp4')
            ->assertJsonPath('items.0.starts_at', '10:00:00')
            ->assertJsonPath('items.1.starts_at', '10:00:20');

        $this->travelTo('2026-10-22 19:00:00');
        $evening = $this->createMedia('Evening Plate.jpg', 'image');
        $evening->update(['duration_seconds' => null]);
        $menuPlaylist = $this->createPlaylist('menu', [$evening]);
        $menuPlaylist->items()->update(['duration_seconds' => 5]);
        $menuSchedule = \App\Models\Schedule::query()->create([
            'name' => 'Menu Window',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $menuSchedule->items()->create([
            'playlist_id' => $menuPlaylist->id,
            'name' => 'menu',
            'start_time' => '18:09:00',
            'end_time' => '20:00:00',
            'start_date' => '2026-10-22',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $menuPlaylist->id,
            'schedule_id' => $menuSchedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $during = $this->getJson(route('screens.playback', $screen).'?at=2026-10-22%2019:00:00&limit=6');
        $during->assertOk();
        $duringNames = collect($during->json('items'))->pluck('playlist')->unique()->sort()->values()->all();
        $this->assertSame(['CMN - LAN - MENU', 'menu'], $duringNames);

        $after = $this->getJson(route('screens.playback', $screen).'?at=2026-10-22%2021:00:00&limit=6');
        $after->assertOk()
            ->assertJsonPath('items.0.starts_at', '21:00:00');
        $afterNames = collect($after->json('items'))->pluck('playlist')->unique()->values()->all();
        $this->assertSame(['CMN - LAN - MENU'], $afterNames);
        $this->assertNotContains('menu', collect($after->json('items'))->pluck('name')->all());

        $dinnerMedia = $this->createMedia('Dinner Board.mp4');
        $dinnerPlaylist = $this->createPlaylist('CMN - DINNER', [$dinnerMedia]);
        $dinner = \App\Models\Schedule::query()->create([
            'name' => 'Dinner Service',
            'status' => 'active',
            'default_playlist_id' => $dinnerPlaylist->id,
            'created_by' => $admin->id,
        ]);
        $dinner->items()->create([
            'playlist_id' => $dinnerPlaylist->id,
            'name' => 'Dinner window',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);

        $replaced = $this->postJson(route('screens.replace-schedule', $screen), [
            'schedule_id' => $dinner->id,
        ]);
        $replaced->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('playback.schedule_name', 'Dinner Service');

        $this->assertDatabaseMissing('screen_assignments', [
            'screen_id' => $screen->id,
            'schedule_id' => $schedule->id,
        ]);
        $this->assertDatabaseHas('screen_assignments', [
            'screen_id' => $screen->id,
            'schedule_id' => $dinner->id,
            'status' => ScreenAssignment::ACTIVE,
        ]);
    }

    public function test_sequence_picks_up_a_playlist_that_opens_while_the_page_is_running(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        [$branch, $location, $screen] = $this->sampleSetup();

        $filler = $this->createMedia('Filler Plate.jpg', 'image');
        $breakfast = $this->createMedia('Breakfast Plate.jpg', 'image');
        $fillerList = $this->createPlaylist('Default', [$filler]);
        $breakfastList = $this->createPlaylist('Breakfast', [$breakfast]);
        $fillerList->items()->update(['duration_seconds' => 5]);
        $breakfastList->items()->update(['duration_seconds' => 10]);

        $schedule = \App\Models\Schedule::query()->create([
            'name' => 'Daypart',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $schedule->items()->create([
            'playlist_id' => $fillerList->id,
            'name' => 'All day',
            'start_time' => '00:00:00',
            'end_time' => '23:59:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        $schedule->items()->create([
            'playlist_id' => $breakfastList->id,
            'name' => 'Breakfast',
            'start_time' => '11:07:00',
            'end_time' => '11:10:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $fillerList->id,
            'schedule_id' => $schedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $page = $this->getJson(route('screens.playback', $screen).'?at=2026-11-02%2011:05:50&limit=24');
        $page->assertOk();
        $items = collect($page->json('items'));

        $this->assertSame('11:05:50', $items->first()['starts_at']);
        $this->assertSame('Default', $items->first()['playlist']);
        $this->assertSame(
            ['Default'],
            $items->filter(fn ($item) => $item['starts_at'] < '11:07:00')->pluck('playlist')->unique()->values()->all()
        );

        $breakfastAt = $items->first(fn ($item) => $item['playlist'] === 'Breakfast');
        $this->assertNotNull($breakfastAt);
        $this->assertSame('11:07:05', $breakfastAt['starts_at']);
        $this->assertSame('Breakfast Plate.jpg', $breakfastAt['name']);
        $this->assertSame(
            'Breakfast',
            $items->firstWhere('starts_at', '11:08:05')['playlist'] ?? null
        );

        $next = $this->getJson(route('screens.playback', $screen).'?at=2026-11-02%2011:05:50&offset=20&limit=20');
        $next->assertOk();
        $later = collect($next->json('items'));
        $this->assertTrue($later->contains(fn ($item) => $item['playlist'] === 'Breakfast' && $item['starts_at'] >= '11:07:00' && $item['starts_at'] <= '11:10:00'));
        $this->assertFalse($later->contains(fn ($item) => $item['starts_at'] > '11:10:01' && $item['playlist'] === 'Breakfast'));
    }
}
