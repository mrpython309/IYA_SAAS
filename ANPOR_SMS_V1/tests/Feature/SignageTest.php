<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Layout;
use App\Models\Location;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\Role;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Models\User;
use App\Http\Controllers\Admin\ScreenController;
use App\Models\ScreenPlaybackDaily;
use App\Services\AssignmentPublisher;
use App\Services\ContentResolver;
use App\Services\PlaybackHistory;
use App\Services\ReportArchive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SignageTest extends TestCase
{
    use RefreshDatabase;

    public function test_browser_and_device_pairing_do_not_revoke_each_other(): void
    {
        [, , $screen] = $this->twoScreens();
        $legacyToken = Str::random(64);
        $screen->forceFill(['api_token' => hash('sha256', $legacyToken)])->save();

        $browser = $this->postJson('/api/tv/register', [
            'screen_code' => $screen->screen_code,
            'pairing_code' => $screen->pairing_code,
        ])->assertOk()->json('token');
        $device = $this->postJson('/api/tv/pair-code', [
            'pairing_code' => $screen->pairing_code,
        ])->assertOk()->json('token');
        $this->postJson('/api/tv/register', [
            'screen_code' => $screen->screen_code,
            'pairing_code' => $screen->pairing_code,
        ])->assertOk();

        foreach ([$legacyToken, $browser, $device] as $token) {
            $this->withToken($token)->getJson('/api/tv/'.$screen->screen_code.'/content')->assertOk();
        }

        $screen->refresh()->forceFill([
            'pairing_code' => Screen::generatePairingCode(),
            'api_token' => null,
            'paired_at' => null,
        ])->save();
        foreach ([$legacyToken, $browser, $device] as $token) {
            $this->withToken($token)->getJson('/api/tv/'.$screen->screen_code.'/content')->assertUnauthorized();
        }
    }

    public function test_live_view_prefers_device_position_and_is_scoped_to_screen(): void
    {
        [, , $screen, $other] = $this->twoScreens();
        $token = $screen->issueToken();
        $url = '/api/tv/'.$screen->screen_code.'/live-state';
        $state = ['source' => 'device', 'version' => 'v1', 'status' => 'playing',
            'tracks' => [['index' => 1, 'position' => 42.5, 'paused' => false]]];
        $this->withToken($token)->postJson($url, $state)->assertOk();
        $state['source'] = 'web';
        $state['tracks'][0]['position'] = 0;
        $this->withToken($token)->postJson($url, $state)->assertOk();
        $this->withToken($token)->getJson($url)->assertOk()
            ->assertJsonPath('state.source', 'device')->assertJsonPath('state.tracks.0.position', 42.5);
        $this->withToken($token)->getJson('/api/tv/'.$other->screen_code.'/live-state')->assertForbidden();
        $this->travel(13)->seconds();
        $this->withToken($token)->getJson($url)->assertOk()->assertJsonPath('state', null);
    }

    public function test_guest_cannot_open_the_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_sign_in_and_an_inactive_account_cannot(): void
    {
        $admin = $this->admin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')->assertOk()->assertSee('Branches');

        $this->post('/logout');

        $admin->update(['status' => User::INACTIVE]);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_screen_assignment_overrides_a_branch_assignment_and_leaves_other_screens_alone(): void
    {
        $admin = $this->admin();
        [$branch, $location, $first, $second] = $this->twoScreens();
        $branchPlaylist = $this->playlist('Branch loop');
        $screenPlaylist = $this->playlist('Festival Offer');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'branch',
            'branch_id' => $branch->id,
            'playlist_id' => $branchPlaylist->id,
        ]);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $first->id,
            'playlist_id' => $screenPlaylist->id,
        ]);

        $resolver = app(ContentResolver::class);

        $this->assertSame($screenPlaylist->id, $resolver->resolve($first->fresh())->playlist->id);
        $this->assertSame($branchPlaylist->id, $resolver->resolve($second->fresh())->playlist->id);

        $token = $second->issueToken();
        $this->withToken($token)
            ->getJson('/api/tv/'.$second->screen_code.'/content')
            ->assertOk()
            ->assertJsonPath('playlist.id', $branchPlaylist->id);
    }

    public function test_a_schedule_plays_only_inside_its_window(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $breakfast = $this->playlist('Breakfast');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $breakfast->id,
            'schedule_name' => 'Breakfast',
            'start_time' => '06:00',
            'end_time' => '11:00',
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(8, 0));
        $this->assertSame($breakfast->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo(now()->setTime(15, 0));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);
    }

    public function test_assigning_a_layout_keeps_the_running_playlist_until_its_stop_time(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $spot = $this->playlist('Spot');
        $publisher = app(AssignmentPublisher::class);
        $day = now()->toDateString();

        $created = $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'start_date' => $day,
            'end_date' => $day,
            'start_time' => '10:00',
            'end_time' => '10:17',
            'repeat' => 'once',
        ]);

        $layout = Layout::query()->create([
            'name' => 'Lobby Board',
            'type' => 'LANDSCAPE',
            'orientation' => 'landscape',
            'resolution' => '1920x1080',
            'zones' => [[
                'id' => 'zone_1',
                'name' => 'Main',
                'x' => 0,
                'y' => 0,
                'width' => 100,
                'height' => 100,
                'items' => [],
            ]],
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'layout_id' => $layout->id,
            'priority' => 350,
            'playback_rule' => ScreenAssignment::RULE_OVERRIDE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $resolver = app(ContentResolver::class);
        $playlistAssignment = $created[0];

        $this->travelTo(now()->setTime(9, 50));
        $before = $resolver->resolve($screen->fresh());
        $this->assertSame('layout', $before->playback);
        $this->assertSame($layout->id, $before->layout['id']);

        $this->travelTo(now()->setTime(10, 12));
        $during = $resolver->resolve($screen->fresh());
        $this->assertSame('playing', $during->playback);
        $this->assertSame($spot->id, $during->playlist->id);
        $this->assertSame(ScreenAssignment::ACTIVE, $playlistAssignment->fresh()->status);
        $this->assertNotNull($during->activeUntil());
        $this->assertTrue(now()->lt(\Illuminate\Support\Carbon::parse($during->activeUntil())));
        $this->assertSame('10:17', \Illuminate\Support\Carbon::parse($during->activeUntil())->format('H:i'));

        $this->travelTo(now()->setTime(10, 18));
        $after = $resolver->resolve($screen->fresh());
        $this->assertSame('layout', $after->playback);
        $this->assertSame($layout->id, $after->layout['id']);
        $this->assertSame(ScreenAssignment::INACTIVE, $playlistAssignment->fresh()->status);
    }

    public function test_a_layout_replaces_an_always_on_playlist_that_has_no_stop_time(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $layout = Layout::query()->create([
            'name' => 'Lobby Board',
            'type' => 'LANDSCAPE',
            'orientation' => 'landscape',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'layout_id' => $layout->id,
            'priority' => 350,
            'playback_rule' => ScreenAssignment::RULE_OVERRIDE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $resolved = app(ContentResolver::class)->resolve($screen->fresh());

        $this->assertSame('layout', $resolved->playback);
        $this->assertSame($layout->id, $resolved->layout['id']);
    }

    public function test_once_assignment_stops_at_the_stop_time_and_returns_to_the_playlist(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $spot = $this->playlist('Spot');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $day = now()->toDateString();
        $created = $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'start_date' => $day,
            'end_date' => $day,
            'start_time' => '10:00',
            'end_time' => '10:17',
            'repeat' => 'once',
            'repeat_forever' => true,
        ]);

        $assignment = $created[0]->fresh(['schedule']);
        $this->assertNotNull($assignment->schedule_id);
        $this->assertSame('once', $assignment->schedule->repeat);
        $this->assertFalse($assignment->schedule->repeat_forever);
        $this->assertSame($day, $assignment->schedule->end_date->toDateString());

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(10, 12));
        $this->assertSame($spot->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo(now()->setTime(10, 18));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);
        $this->assertSame(ScreenAssignment::INACTIVE, $assignment->fresh()->status);

        $this->travelTo(now()->addDay()->setTime(10, 12));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->actingAs($admin)
            ->get(route('assignments.index', ['tab' => 'list']))
            ->assertOk()
            ->assertSee('10:17 AM')
            ->assertSee('Once');
    }

    public function test_a_once_stop_earlier_than_the_start_does_not_keep_playing(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $spot = $this->playlist('Spot');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'start_time' => '10:20',
            'end_time' => '10:17',
            'repeat' => 'once',
        ]);

        $this->travelTo(now()->setTime(10, 24));
        $resolved = app(ContentResolver::class)->resolve($screen->fresh());

        $this->assertSame($always->id, $resolved->playlist->id);
    }

    public function test_the_assign_form_keeps_a_once_stop_time(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $spot = $this->playlist('Spot');

        $today = now();
        $when = $today->format('m/d/Y');

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'timing_mode' => 'scheduled',
            'first_start' => $when.', 10:00:00',
            'first_stop' => $when.', 10:17:00',
            'repeat' => 'once',
            'repeat_forever' => '1',
            'repeat_days' => ['1', '2', '3', '4', '5', '6', '7'],
        ])->assertRedirect(route('assignments.index', ['tab' => 'list']));

        $assignment = ScreenAssignment::query()->latest('id')->first();
        $assignment->load('schedule');
        $this->assertSame('once', $assignment->schedule->repeat);
        $this->assertFalse($assignment->schedule->repeat_forever);
        $this->assertSame($today->toDateString(), $assignment->schedule->end_date->toDateString());
        $this->assertStringStartsWith('10:17', (string) $assignment->schedule->end_time);

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'timing_mode' => 'scheduled',
            'first_start' => $when.', 10:20:00',
            'first_stop' => $when.', 10:17:00',
            'repeat' => 'once',
        ])->assertSessionHasErrors('end_time');
    }

    public function test_weekly_assignment_plays_only_on_chosen_days_between_start_and_stop(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $spot = $this->playlist('Lunch Spot');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $today = now();
        $iso = (string) $today->dayOfWeekIso;

        $created = $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'start_date' => $today->toDateString(),
            'start_time' => '11:35',
            'end_time' => '12:35',
            'repeat' => 'weekly',
            'repeat_days' => [$iso],
            'repeat_forever' => true,
        ]);

        $schedule = $created[0]->fresh('schedule')->schedule;
        $this->assertSame('weekly', $schedule->repeat);
        $this->assertTrue($schedule->repeat_forever);
        $this->assertNull($schedule->end_date);
        $this->assertSame([$iso], array_map('strval', $schedule->repeat_days ?? []));

        $resolver = app(ContentResolver::class);

        $this->travelTo($today->copy()->setTime(12, 0));
        $this->assertSame($spot->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo($today->copy()->setTime(12, 36));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo($today->copy()->addDay()->setTime(12, 0));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);
    }

    public function test_the_assign_form_saves_weekly_days_and_repeat_until(): void
    {
        $admin = $this->admin();
        [, , $screen] = $this->twoScreens();
        $spot = $this->playlist('Spot');
        $when = now()->format('m/d/Y');
        $until = now()->addMonth()->format('m/d/Y');

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'timing_mode' => 'scheduled',
            'first_start' => $when.', 11:35:00',
            'first_stop' => $when.', 12:35:00',
            'repeat' => 'weekly',
            'repeat_days' => ['1', '3'],
            'repeat_until' => $until,
        ])->assertRedirect(route('assignments.index', ['tab' => 'list']));

        $schedule = ScreenAssignment::query()->latest('id')->first()->schedule;
        $this->assertSame('weekly', $schedule->repeat);
        $this->assertFalse($schedule->repeat_forever);
        $this->assertSame(now()->addMonth()->toDateString(), $schedule->end_date->toDateString());
        $this->assertEquals(['1', '3'], array_map('strval', $schedule->repeat_days ?? []));
        $this->assertStringStartsWith('11:35', (string) $schedule->start_time);
        $this->assertStringStartsWith('12:35', (string) $schedule->end_time);

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'timing_mode' => 'scheduled',
            'first_start' => $when.', 11:35:00',
            'first_stop' => $when.', 12:35:00',
            'repeat' => 'weekly',
            'repeat_forever' => '1',
        ])->assertSessionHasErrors('repeat_days');

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'timing_mode' => 'scheduled',
            'first_start' => $when.', 11:35:00',
            'first_stop' => $when.', 12:35:00',
            'repeat' => 'daily',
            'repeat_forever' => '1',
            'repeat_days' => ['1', '2', '3', '4', '5', '6', '7'],
        ])->assertRedirect(route('assignments.index', ['tab' => 'list']));

        $daily = ScreenAssignment::query()->latest('id')->first()->schedule;
        $this->assertSame('daily', $daily->repeat);
        $this->assertTrue($daily->repeat_forever);
        $this->assertNull($daily->end_date);
        $this->assertTrue($daily->repeat_days === null || $daily->repeat_days === []);
    }

    public function test_selecting_a_playlist_publishes_immediately_and_records_assignment_history(): void
    {
        $admin = $this->admin();
        [, , $screen] = $this->twoScreens();
        $spot = $this->playlist('Spot');

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
        ])->assertRedirect(route('assignments.index', ['tab' => 'list']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('screen_assignments', [
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'status' => ScreenAssignment::ACTIVE,
        ]);
        $this->assertSame($spot->id, app(ContentResolver::class)->resolve($screen->fresh())->playlist->id);
    }

    public function test_a_playlist_time_window_plays_only_between_start_and_end(): void
    {
        $admin = $this->admin();
        [, , $screen] = $this->twoScreens();
        $spot = $this->playlist('Lunch');

        $this->actingAs($admin)->post(route('assignments.store'), [
            'scope' => 'screen',
            'screen_id' => $screen->id,
            'playlist_id' => $spot->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'start_time' => '11:00',
            'end_time' => '14:00',
            'repeat' => 'daily',
        ])->assertRedirect(route('assignments.index', ['tab' => 'list']))
            ->assertSessionHasNoErrors();

        $resolver = app(ContentResolver::class);
        $this->travelTo(now()->setTime(12, 0));
        $this->assertSame($spot->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo(now()->setTime(15, 0));
        $resolved = $resolver->resolve($screen->fresh());
        $this->assertNotSame($spot->id, $resolved->playlist?->id);
    }

    public function test_a_schedule_slot_plays_only_inside_its_own_start_and_end(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $breakfast = $this->playlist('Breakfast');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $schedule = \App\Models\Schedule::query()->create([
            'name' => 'Lunch Schedule 1',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $schedule->items()->create([
            'playlist_id' => $breakfast->id,
            'name' => 'breakfast',
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $breakfast->id,
            'schedule_id' => $schedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(16, 30));
        $this->assertSame($breakfast->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo(now()->setTime(15, 59));
        $resolved = $resolver->resolve($screen->fresh());
        $this->assertSame($always->id, $resolved->playlist->id);

        $this->actingAs($admin)
            ->get(route('assignments.index', ['tab' => 'list']))
            ->assertOk()
            ->assertSee('16:00 - 18:00')
            ->assertSee('breakfast · Daily · Forever');
    }

    public function test_a_weekly_schedule_slot_plays_only_on_the_selected_days(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $always = $this->playlist('Welcome');
        $breakfast = $this->playlist('Breakfast');
        $publisher = app(AssignmentPublisher::class);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $always->id,
        ]);

        $today = now();
        $iso = (string) $today->dayOfWeekIso;
        $schedule = \App\Models\Schedule::query()->create([
            'name' => 'Weekly Breakfast',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $schedule->items()->create([
            'playlist_id' => $breakfast->id,
            'name' => 'breakfast',
            'start_date' => $today->toDateString(),
            'start_time' => '11:35:00',
            'end_time' => '12:35:00',
            'repeat' => 'weekly',
            'repeat_days' => [$iso],
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $breakfast->id,
            'schedule_id' => $schedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo($today->copy()->setTime(12, 0));
        $this->assertSame($breakfast->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo($today->copy()->setTime(13, 0));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);

        $this->travelTo($today->copy()->addDay()->setTime(12, 0));
        $this->assertSame($always->id, $resolver->resolve($screen->fresh())->playlist->id);
    }

    public function test_overlapping_schedules_play_both_playlists_until_the_shorter_one_stops(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $fullDay = $this->playlist('Full day');
        $breakfast = $this->playlist('Breakfast');
        $publisher = app(AssignmentPublisher::class);
        $today = now()->toDateString();

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $fullDay->id,
            'schedule_name' => 'Full day',
            'start_date' => $today,
            'start_time' => '06:00',
            'end_time' => '22:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);

        $publisher->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $breakfast->id,
            'schedule_name' => 'Breakfast',
            'start_date' => $today,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(7, 0));
        $morning = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['Full day'], array_column($morning['items'], 'name'));

        $this->travelTo(now()->setTime(9, 0));
        $overlap = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['Full day', 'Breakfast'], array_column($overlap['items'], 'name'));
        $this->assertSame('Full day + Breakfast', $overlap['name']);

        $this->travelTo(now()->setTime(10, 1));
        $after = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['Full day'], array_column($after['items'], 'name'));

        $this->travelTo(now()->setTime(22, 1));
        $this->assertSame('empty', $resolver->resolve($screen->fresh())->playback);
    }

    public function test_overlapping_slots_on_one_schedule_play_together(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $fullDay = $this->playlist('Full day');
        $breakfast = $this->playlist('Breakfast');

        $schedule = \App\Models\Schedule::query()->create([
            'name' => 'Daypart',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $schedule->items()->create([
            'playlist_id' => $fullDay->id,
            'name' => 'Full day',
            'start_time' => '06:00:00',
            'end_time' => '22:00:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        $schedule->items()->create([
            'playlist_id' => $breakfast->id,
            'name' => 'Breakfast',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'repeat' => 'daily',
            'repeat_forever' => true,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $fullDay->id,
            'schedule_id' => $schedule->id,
            'priority' => 300,
            'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $resolver = app(ContentResolver::class);

        $this->travelTo(now()->setTime(7, 30));
        $morning = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['Full day'], array_column($morning['items'], 'name'));

        $this->travelTo(now()->setTime(8, 30));
        $overlap = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['Full day', 'Breakfast'], array_column($overlap['items'], 'name'));

        $this->travelTo(now()->setTime(11, 0));
        $later = $resolver->resolve($screen->fresh())->playlistPayload($resolver);
        $this->assertSame(['Full day'], array_column($later['items'], 'name'));
    }

    public function test_inactive_branch_disables_playback(): void
    {
        [$branch, , $screen] = $this->twoScreens();
        $branch->update(['status' => Branch::INACTIVE]);

        $resolved = app(ContentResolver::class)->resolve($screen->fresh());

        $this->assertSame('disabled', $resolved->playback);
        $this->assertSame('branch_inactive', $resolved->reason);
    }

    public function test_player_requests_update_live_state_without_accessing_playback_history(): void
    {
        [$branch, $location, $screen] = $this->twoScreens();
        $assigned = $this->playlist('Assigned clip');
        $previous = $this->playlist('Previous clip');
        $assignedMedia = $assigned->items()->firstOrFail()->media_id;
        $previousMedia = $previous->items()->firstOrFail()->media_id;
        $assignment = ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $assigned->id,
            'playback_rule' => ScreenAssignment::RULE_OVERRIDE,
            'published_at' => now(),
        ]);
        $oldHistory = $screen->heartbeats()->create([
            'playlist_id' => $assigned->id,
            'media_id' => $assignedMedia,
            'status' => 'playing',
            'reported_at' => now()->subHour(),
        ]);
        $this->withToken($screen->issueToken())->withHeader('X-Player-Source', 'device');
        $url = '/api/tv/'.$screen->screen_code;

        DB::enableQueryLog();
        try {
            $this->postJson('/api/tv/heartbeat', [
                'screen_code' => $screen->screen_code,
                'status' => 'playing',
                'current_playlist' => $previous->id,
                'current_media' => $previousMedia,
            ])->assertOk()->assertJsonPath('ok', true);
            $screen->refresh();
            $this->assertNotNull($screen->last_seen_at);
            $this->assertSame('online', $screen->connection_status);
            $this->assertEquals($previous->id, $screen->current_playlist_id);
            $this->assertEquals($previousMedia, $screen->last_media_id);

            $version = $this->getJson($url.'/content')->assertOk()->json('version');
            $this->postJson($url.'/live-state', [
                'source' => 'device',
                'version' => $version,
                'status' => 'playing',
                'tracks' => [['index' => 0, 'position' => 5, 'paused' => false]],
            ])->assertOk();
            $this->getJson($url.'/live-state')->assertOk()->assertJsonPath('state.tracks.0.position', 5);
            $this->assertEquals($assignedMedia, $screen->fresh()->last_media_id);

            $this->postJson($url.'/acknowledge', [
                'assignment_id' => $assignment->id,
                'playlist_id' => $previous->id,
                'media_id' => $previousMedia,
                'status' => 'playing',
            ])->assertOk();
            $this->assertEquals(1, $assignment->fresh()->played_count);
            $this->assertEquals($previousMedia, $screen->fresh()->last_media_id);
            $queries = array_column(DB::getQueryLog(), 'query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $this->assertEmpty(array_filter($queries, static fn (string $sql): bool => str_contains(strtolower($sql), 'screen_heartbeats')));
        $this->assertSame([$oldHistory->id], $screen->heartbeats()->pluck('id')->all());
    }

    public function test_report_date_range_includes_both_days_and_preserves_export_totals(): void
    {
        [, , $screen] = $this->twoScreens();
        $playlist = $this->playlist('Report playlist');
        $item = $playlist->items()->firstOrFail();
        $item->update(['duration_seconds' => 12]);

        $history = app(PlaybackHistory::class);
        foreach ([
            ['2026-12-08 23:59:59', 'playing'],
            ['2026-12-09 00:00:00', 'playing'],
            ['2026-12-10 23:59:59', 'playing'],
            ['2026-12-10 20:00:00', 'standby'],
            ['2026-12-11 00:00:00', 'playing'],
        ] as [$reportedAt, $status]) {
            $history->record($screen->id, $playlist->id, $item->media_id, $status, \Carbon\Carbon::parse($reportedAt));
        }

        $this->actingAs($this->admin());
        $filters = [
            'from_date' => '2026-12-10',
            'end_date' => '2026-12-09',
            'report_type' => 'media',
            'item_id' => $item->media_id,
        ];

        $report = $this->getJson(route('reports.index', $filters))
            ->assertOk()
            ->assertJsonPath('data.total_hits', 2)
            ->assertJsonPath('data.total_duration_seconds', 24)
            ->assertJsonPath('data.total_displays', 1)
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.day', '2026-12-10')
            ->assertJsonPath('data.rows.1.day', '2026-12-09')
            ->json('data.rows');

        $csv = $this->get(route('reports.export.csv', $filters))->assertOk()->streamedContent();
        $rows = array_map(str_getcsv(...), preg_split('/\R/', trim($csv)));
        $this->assertSame(['#', 'Day', 'Display', 'Count', 'Duration'], array_shift($rows));
        $this->assertSame(array_map(static fn (array $entry): array => [
            (string) $entry['index'], $entry['day'], $entry['display'], (string) $entry['count'], $entry['duration'],
        ], $report), $rows);
        $this->assertSame(5, ScreenPlaybackDaily::query()->count());
        $this->assertSame(0, $screen->heartbeats()->count());

        app(ReportArchive::class)->closeCompletedDays();
        $this->assertSame(0, ScreenPlaybackDaily::query()->where('stat_date', '<', now()->toDateString())->count());

        $this->getJson(route('reports.index', $filters))
            ->assertOk()
            ->assertJsonPath('data.total_hits', 2)
            ->assertJsonPath('data.total_duration_seconds', 24)
            ->assertJsonPath('data.total_displays', 1)
            ->assertJsonCount(2, 'data.rows')
            ->assertJsonPath('data.rows.0.day', '2026-12-10')
            ->assertJsonPath('data.rows.1.day', '2026-12-09');
    }

    public function test_display_statistics_reads_compact_daily_history(): void
    {
        [, , $screen] = $this->twoScreens();
        $playlist = $this->playlist('Stats playlist');
        $item = $playlist->items()->firstOrFail();
        $item->media->update(['duration_seconds' => 10]);
        $history = app(PlaybackHistory::class);
        $day = now()->toDateString();

        foreach (range(1, 10) as $ignored) {
            $history->record($screen->id, $playlist->id, $item->media_id, 'playing', now()->setTime(10, 15));
        }
        foreach (range(1, 4) as $ignored) {
            $history->record($screen->id, $playlist->id, $item->media_id, 'playing', now()->setTime(22, 15));
        }

        $stats = app(ScreenController::class);
        $allDay = $stats->getDisplayStatisticsData($day, $day, '00:00', '23:59');
        $business = $stats->getDisplayStatisticsData($day, $day, '09:00', '18:00');

        $this->assertSame(140, $allDay['stats'][$screen->id]['publish'][0]);
        $this->assertSame(100, $business['stats'][$screen->id]['publish'][0]);
    }

    public function test_report_row_lists_each_day_since_the_display_was_created(): void
    {
        [, , $screen] = $this->twoScreens();
        $screen->forceFill(['created_at' => now()->subDays(2)->startOfDay()])->save();
        $playlist = $this->playlist('Stored report');
        $item = $playlist->items()->firstOrFail();
        $item->update(['duration_seconds' => 12]);
        app(PlaybackHistory::class)->record(
            $screen->id,
            $playlist->id,
            $item->media_id,
            'playing',
            now()->subDay()->setTime(11, 0)
        );

        $from = now()->subDays(2)->toDateString();
        $stored = app(ReportArchive::class)->forRange('display', $screen->id, $from, now()->toDateString());
        $row = DB::table('reports')->where('report_type', 'display')->where('subject_id', $screen->id)->first();
        $days = json_decode((string) $row->days, true);

        $this->assertSame($from, substr((string) $row->starts_on, 0, 10));
        $this->assertSame([$from, now()->subDay()->toDateString(), now()->toDateString()], array_keys($days));
        $this->assertSame(1, $stored['hits']);
        $this->assertSame(12, $stored['duration_seconds']);
        $this->assertSame(1, $row->hits);
        $this->assertSame(1, DB::table('reports')->where('report_type', 'display')->where('subject_id', $screen->id)->count());
    }

    public function test_finished_day_is_stored_on_the_report_then_removed_from_daily_playback(): void
    {
        [, , $screen] = $this->twoScreens();
        $playlist = $this->playlist('Closed day');
        $item = $playlist->items()->firstOrFail();
        $item->update(['duration_seconds' => 10]);
        $item->media->update(['duration_seconds' => 10]);
        $history = app(PlaybackHistory::class);
        $yesterday = now()->subDay();

        foreach (range(1, 2) as $ignored) {
            $history->record($screen->id, $playlist->id, $item->media_id, 'playing', $yesterday->copy()->setTime(10, 15));
        }
        $history->record($screen->id, $playlist->id, $item->media_id, 'playing', $yesterday->copy()->setTime(22, 15));
        $history->record($screen->id, $playlist->id, $item->media_id, 'playing', now()->setTime(9, 0));

        $deleted = app(ReportArchive::class)->closeCompletedDays();

        $this->assertSame(1, $deleted);
        $this->assertSame([now()->toDateString()], ScreenPlaybackDaily::query()->pluck('stat_date')->map(fn ($date) => $date->toDateString())->all());

        $stored = app(ReportArchive::class)->forRange('display', $screen->id, $yesterday->toDateString(), $yesterday->toDateString());
        $this->assertSame(3, $stored['hits']);
        $this->assertSame(30, $stored['duration_seconds']);

        $stats = app(ScreenController::class);
        $day = $yesterday->toDateString();
        $this->assertSame(30, $stats->getDisplayStatisticsData($day, $day, '00:00', '23:59')['stats'][$screen->id]['publish'][0]);
        $this->assertSame(20, $stats->getDisplayStatisticsData($day, $day, '09:00', '18:00')['stats'][$screen->id]['publish'][0]);

        $this->assertSame(0, app(ReportArchive::class)->closeCompletedDays());
        $this->assertSame(1, ScreenPlaybackDaily::query()->count());
        $again = app(ReportArchive::class)->forRange('display', $screen->id, $yesterday->toDateString(), $yesterday->toDateString());
        $this->assertSame(3, $again['hits']);
    }

    public function test_a_renamed_text_file_is_rejected_and_a_real_image_is_stored(): void
    {
        Storage::fake('public');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/media', [
            'name' => 'Fake',
            'status' => 'active',
            'file' => UploadedFile::fake()->createWithContent('photo.jpg', 'this is not an image'),
        ])->assertSessionHasErrors('file');

        $this->actingAs($admin)->post('/media', [
            'name' => 'Welcome',
            'status' => 'active',
            'file' => UploadedFile::fake()->image('welcome.jpg', 40, 20),
        ])->assertRedirect();

        $this->assertDatabaseHas('media', ['name' => 'Welcome', 'type' => 'image']);
    }

    public function test_confirmed_media_deletion_detaches_regular_and_direct_playlist_references(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $media = $this->mediaFile('VDO1');

        $direct = Playlist::query()->create([
            'name' => 'VDO1',
            'description' => 'Published as a single file.',
            'is_direct' => true,
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $direct->items()->create([
            'media_id' => $media->id,
            'display_order' => 1,
        ]);
        ScreenAssignment::query()->create([
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $direct->id,
            'priority' => 1,
            'status' => ScreenAssignment::ACTIVE,
            'assigned_by' => $admin->id,
            'published_at' => now(),
        ]);

        $playlist = Playlist::query()->create([
            'name' => 'Test',
            'status' => 'active',
            'is_direct' => false,
        ]);
        $item = $playlist->items()->create([
            'media_id' => $media->id,
            'display_order' => 1,
            'duration_seconds' => 5,
        ]);

        $this->actingAs($admin)->get(route('media.show', $media))
            ->assertOk()->assertSee('This media is present in playlist(s): Test.');
        $this->actingAs($admin)->delete(route('media.destroy', $media))
            ->assertRedirect(route('media.index'))->assertSessionHas('success');

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->assertDatabaseMissing('playlist_items', ['media_id' => $media->id]);
        $this->assertDatabaseMissing('playlists', ['id' => $direct->id]);
        $this->assertDatabaseMissing('screen_assignments', ['playlist_id' => $direct->id]);
    }

    public function test_a_location_cannot_be_attached_to_the_wrong_branch(): void
    {
        $admin = $this->admin();
        $first = Branch::query()->create([
            'branch_code' => 'CBE',
            'branch_name' => 'Coimbatore',
            'status' => 'active',
        ]);
        $second = Branch::query()->create([
            'branch_code' => 'CHN',
            'branch_name' => 'Chennai',
            'status' => 'active',
        ]);
        $location = Location::query()->create([
            'branch_id' => $second->id,
            'location_code' => 'REC',
            'location_name' => 'Reception',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/screens', [
            'screen_name' => 'Reception TV',
            'branch_id' => $first->id,
            'location_id' => $location->id,
            'device_type' => 'Android Smart TV',
            'orientation' => 'landscape',
            'status' => 'active',
        ])->assertSessionHasErrors('location_id');
    }

    public function test_assigned_playback_includes_studio_edits(): void
    {
        $admin = $this->admin();
        [$branch, $location, $screen] = $this->twoScreens();
        $playlist = $this->playlist('Breakfast Media');
        $media = $playlist->items()->first()->media;
        $media->update([
            'type' => 'video',
            'mime_type' => 'video/mp4',
            'studio_data' => [
                'fitMode' => 'contain',
                'aspectRatio' => '16:9',
                'layers' => [
                    ['id' => 't1', 'type' => 'text', 'text' => 'AnnaPoorna', 'x' => 50, 'y' => 28, 'fontSize' => 32, 'color' => '#ffffff'],
                ],
                'videoAdjust' => ['brightness' => 110, 'contrast' => 100, 'rotation' => 0, 'flipH' => false, 'flipV' => false],
            ],
            'trim_start' => 1.5,
            'trim_end' => 4.0,
        ]);

        app(AssignmentPublisher::class)->publish($admin, [
            'scope' => 'screen',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'screen_id' => $screen->id,
            'playlist_id' => $playlist->id,
        ]);

        $this->withToken($screen->issueToken())
            ->getJson('/api/tv/'.$screen->screen_code.'/content')
            ->assertOk()
            ->assertJsonPath('playlist.items.0.studio.layers.0.text', 'AnnaPoorna')
            ->assertJsonPath('playlist.items.0.studio.fitMode', 'contain')
            ->assertJsonPath('playlist.items.0.studio.videoAdjust.brightness', 110)
            ->assertJsonPath('playlist.items.0.studio.trimStart', 1.5)
            ->assertJsonPath('playlist.items.0.studio.trimEnd', 4);
    }

    public function test_a_display_keeps_one_schedule_and_the_list_shows_if_it_is_on_a_tv(): void
    {
        $admin = $this->admin();
        [$branch, $location, $first, $second] = $this->twoScreens();
        $morning = \App\Models\Schedule::query()->create([
            'name' => 'Morning',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        $evening = \App\Models\Schedule::query()->create([
            'name' => 'Evening',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);
        \App\Models\Schedule::query()->create([
            'name' => 'Unused Board',
            'status' => 'active',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->postJson(route('schedules.assign-displays', $morning), [
            'scope' => 'screens',
            'screen_ids' => [$first->id, $second->id],
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('display_count', 2);

        $this->actingAs($admin)->postJson(route('schedules.assign-displays', $evening), [
            'scope' => 'screens',
            'screen_ids' => [$first->id],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseMissing('screen_assignments', [
            'screen_id' => $first->id,
            'schedule_id' => $evening->id,
        ]);

        $this->actingAs($admin)->postJson(route('schedules.assign-displays', $morning), [
            'scope' => 'screens',
            'screen_ids' => [$second->id],
        ])->assertOk()
            ->assertJsonPath('display_count', 1);

        $this->actingAs($admin)->postJson(route('schedules.assign-displays', $evening), [
            'scope' => 'screens',
            'screen_ids' => [$first->id],
        ])->assertOk()
            ->assertJsonPath('display_count', 1);

        $page = $this->actingAs($admin)->get(route('schedules.index'));
        $page->assertOk();
        $html = $page->getContent();
        $this->assertMatchesRegularExpression('/data-name="Morning"[^>]*data-display-count="1"/', $html);
        $this->assertMatchesRegularExpression('/data-name="Evening"[^>]*data-display-count="1"/', $html);
        $this->assertMatchesRegularExpression('/data-name="Unused Board"[^>]*data-display-count="0"/', $html);
        $page->assertSee('Assigned · 1 TV')
            ->assertSee('Not assigned');
    }

    public function test_tv_page_does_not_expose_admin_navigation(): void
    {
        [, , $screen] = $this->twoScreens();

        $this->get('/tv/'.$screen->screen_code)
            ->assertOk()
            ->assertSee($screen->screen_code)
            ->assertDontSee('Screen Management');
    }

    private function admin(): User
    {
        $role = Role::query()->create([
            'name' => 'Super Admin',
            'slug' => 'super-admin',
        ]);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * @return array{0: Branch, 1: Location, 2: Screen, 3: Screen}
     */
    public function test_observing_native_screen_does_not_keep_it_online(): void
    {
        [, , $screen] = $this->twoScreens();
        $token = $screen->issueToken();
        $this->withToken($token)->withHeader('X-Player-Source', 'device')
            ->getJson('/api/tv/'.$screen->screen_code.'/content')->assertOk();
        $lastSeen = $screen->fresh()->last_seen_at;
        $this->travel(\App\Support\PlayerPresence::DEVICE_OFFLINE_AFTER_SECONDS + 1)->seconds();
        $this->withHeader('X-Player-Source', 'preview')
            ->getJson('/api/tv/'.$screen->screen_code.'/content')->assertOk();
        $this->withHeader('X-Player-Source', 'web')->postJson('/api/tv/heartbeat', [
            'screen_code' => $screen->screen_code, 'status' => 'playing',
        ])->assertOk();
        $this->assertTrue($screen->fresh()->last_seen_at->equalTo($lastSeen));
        $this->assertFalse($screen->fresh()->isOnline());
        $this->withHeader('X-Player-Source', 'device')->postJson('/api/tv/heartbeat', [
            'screen_code' => $screen->screen_code, 'status' => 'playing',
        ])->assertOk();
        $this->assertTrue($screen->fresh()->isOnline());
    }

    public function test_live_view_uses_device_sample_and_never_falls_back_to_browser_after_it_expires(): void
    {
        [, , $screen] = $this->twoScreens();
        $token = $screen->issueToken();
        $url = '/api/tv/'.$screen->screen_code.'/live-state';
        $this->withToken($token)->withHeader('X-Player-Source', 'device')->postJson($url, [
            'source' => 'device', 'version' => 'test-version', 'status' => 'playing',
            'tracks' => [['index' => 1, 'position' => 4.5, 'paused' => false]],
        ])->assertOk();
        $this->withHeader('X-Player-Source', 'web')->postJson($url, [
            'source' => 'web', 'version' => 'test-version', 'status' => 'playing',
            'tracks' => [['index' => 0, 'position' => 0, 'paused' => false]],
        ])->assertOk();
        $this->withHeader('X-Player-Source', 'preview')->getJson($url)
            ->assertOk()->assertJsonPath('state.source', 'device')->assertJsonPath('state.tracks.0.index', 1);
        $key = 'tv-live:'.$screen->id.':'.hash('sha256', $screen->displayToken());
        \Illuminate\Support\Facades\Cache::forget($key.':device');
        $this->getJson($url)->assertJsonPath('state', null);
    }
    private function twoScreens(): array
    {
        $branch = Branch::query()->create([
            'branch_code' => 'CBE',
            'branch_name' => 'Coimbatore',
            'status' => 'active',
        ]);
        $location = Location::query()->create([
            'branch_id' => $branch->id,
            'location_code' => 'REC',
            'location_name' => 'Reception',
            'status' => 'active',
        ]);

        return [$branch, $location, $this->screen($branch, $location, 'TV-CBE-REC-001'), $this->screen($branch, $location, 'TV-CBE-REC-002')];
    }

    private function screen(Branch $branch, Location $location, string $code): Screen
    {
        return Screen::query()->create([
            'screen_code' => $code,
            'screen_name' => $code,
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'device_type' => 'Android Smart TV',
            'orientation' => 'landscape',
            'status' => 'active',
            'pairing_code' => Screen::generatePairingCode(),
        ]);
    }

    private function mediaFile(string $name): Media
    {
        Storage::disk('public')->put('media/'.$name.'.mp4', 'video');

        return Media::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'type' => 'video',
            'mime_type' => 'video/mp4',
            'disk' => 'public',
            'file_path' => 'media/'.$name.'.mp4',
            'file_size' => 1000,
            'status' => 'active',
        ]);
    }

    public function test_playlist_editor_loads_media_separately_and_keeps_existing_items(): void
    {
        $playlist = $this->playlist('Menu clip');
        $video = $playlist->items()->firstOrFail()->media;
        $video->update(['type' => 'video', 'duration_seconds' => 20]);
        $libraryMedia = $this->playlist('Other playlist')->items()->firstOrFail()->media;
        $libraryMedia->update(['name' => 'Library-only poster']);

        $response = $this->actingAs($this->admin())
            ->get(route('playlists.edit', $playlist))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertSee('data-library-url=', false)
            ->assertSee('.zt-builder-page {', false)
            ->assertSee($video->name)
            ->assertDontSee($libraryMedia->name);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $videos = $xpath->query('//video');
        $this->assertCount(1, $videos);
        $this->assertSame('preview-video-display', $videos->item(0)->getAttribute('id'));
        $this->assertFalse($videos->item(0)->hasAttribute('src'));
    }

    public function test_all_playlists_only_loads_media_for_the_selected_playlist(): void
    {
        $playlist = $this->playlist('Selected playlist');
        $media = $playlist->items()->firstOrFail()->media;
        $media->update(['name' => 'Selected clip', 'type' => 'video']);

        $this->actingAs($this->admin())
            ->get(route('playlists.index'))
            ->assertOk()
            ->assertSee('Selected playlist')
            ->assertDontSee('Selected clip')
            ->assertDontSee('preload="metadata"', false);

        $this->getJson(route('playlists.media', $playlist))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Selected clip')
            ->assertJsonPath('0.url', $media->playbackUrl());
    }

    public function test_playlist_editor_media_is_paginated_and_searches_active_media_across_pages(): void
    {
        foreach (range(1, 25) as $index) {
            $this->playlist('Poster '.$index);
        }
        $video = $this->playlist('Menu 100%')->items()->firstOrFail()->media;
        $video->update(['type' => 'video', 'trim_start' => 2, 'trim_end' => 9]);
        $this->playlist('Menu 100% expired')->items()->firstOrFail()->media->update(['status' => Media::INACTIVE]);

        $url = route('playlists.editor-media');
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($this->admin());

        $this->getJson($url.'?type=image')->assertOk()
            ->assertJsonCount(24, 'items')->assertJsonPath('has_more', true);
        $this->getJson($url.'?type=image&page=2')->assertOk()
            ->assertJsonCount(1, 'items')->assertJsonPath('has_more', false);
        $this->getJson($url.'?type=video&q=100%25')->assertOk()
            ->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $video->id)
            ->assertJsonPath('items.0.duration', 7)->assertJsonPath('items.0.url', $video->playbackUrl());
        $this->getJson($url.'?type=image&q=Menu')->assertOk()->assertJsonCount(0, 'items');
    }

    private function playlist(string $name): Playlist
    {
        $media = Media::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'type' => 'image',
            'mime_type' => 'image/jpeg',
            'disk' => 'public',
            'file_path' => 'media/'.$name.'.jpg',
            'file_size' => 1000,
            'status' => 'active',
        ]);
        $playlist = Playlist::query()->create([
            'name' => $name,
            'status' => 'active',
            'is_direct' => false,
        ]);
        $playlist->items()->create([
            'media_id' => $media->id,
            'display_order' => 1,
            'duration_seconds' => 10,
        ]);

        return $playlist;
    }
}
