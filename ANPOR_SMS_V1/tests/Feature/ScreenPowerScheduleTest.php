<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Location;
use App\Models\Role;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScreenPowerScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['signage.timezone' => 'Asia/Kolkata']);
    }

    public function test_daytime_schedule_includes_wake_time_and_excludes_sleep_time(): void
    {
        $screen = new Screen([
            'is_powered_on' => true,
            'power_schedule_enabled' => true,
            'power_on_time' => '06:00',
            'power_off_time' => '23:00',
        ]);

        foreach (['05:59' => false, '06:00' => true, '22:59' => true, '23:00' => false] as $time => $expected) {
            $this->travelTo(Carbon::parse('2026-11-13 '.$time, 'Asia/Kolkata'));
            $this->assertSame($expected, $screen->isOperatingNow(), $time);
        }
    }

    public function test_overnight_schedule_wakes_in_the_evening_and_sleeps_next_morning(): void
    {
        $screen = new Screen([
            'is_powered_on' => true,
            'power_schedule_enabled' => true,
            'power_on_time' => '22:00',
            'power_off_time' => '06:00',
        ]);

        foreach (['00:00' => true, '05:59' => true, '06:00' => false, '21:59' => false, '22:00' => true] as $time => $expected) {
            $this->travelTo(Carbon::parse('2026-11-13 '.$time, 'Asia/Kolkata'));
            $this->assertSame($expected, $screen->isOperatingNow(), $time);
        }
    }

    public function test_power_schedule_uses_configured_timezone_even_when_app_timezone_is_utc(): void
    {
        config(['app.timezone' => 'UTC']);
        $this->travelTo(Carbon::parse('2026-11-13 00:45:00', 'UTC'));
        $screen = new Screen([
            'is_powered_on' => true,
            'power_schedule_enabled' => true,
            'power_on_time' => '06:00',
            'power_off_time' => '07:00',
        ]);

        $this->assertTrue($screen->isOperatingNow());
        $this->assertSame('Asia/Kolkata', Screen::powerScheduleTimezone());
    }

    public function test_disabled_schedule_and_manual_power_have_predictable_precedence(): void
    {
        $screen = new Screen(['is_powered_on' => true, 'power_schedule_enabled' => false]);
        $this->assertTrue($screen->isOperatingNow());

        $screen->is_powered_on = false;
        $this->assertFalse($screen->isOperatingNow());

        $screen->power_schedule_enabled = true;
        $this->assertFalse($screen->isOperatingNow());
    }

    public function test_legacy_time_values_are_normalized_to_minute_precision(): void
    {
        $screen = new Screen([
            'is_powered_on' => true,
            'power_schedule_enabled' => true,
            'power_on_time' => '6:00:00',
            'power_off_time' => '23:00:00',
        ]);
        $this->travelTo(Carbon::parse('2026-11-13 06:00:00', 'Asia/Kolkata'));

        $this->assertSame('06:00', $screen->power_on_time);
        $this->assertSame('23:00', $screen->power_off_time);
        $this->assertTrue($screen->isOperatingNow());
    }

    public function test_controls_reject_invalid_or_blank_enabled_schedule_times(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();

        foreach (['25:00', '12:60', '7:00', '12:00:30', 'noon', '', null] as $invalid) {
            $this->postJson(route('screens.controls', $screen), [
                'power_schedule_enabled' => true,
                'power_on_time' => $invalid,
                'power_off_time' => '23:00',
            ])->assertUnprocessable()->assertJsonValidationErrors('power_on_time');
        }

        $this->assertSame('06:00', $screen->fresh()->power_on_time);
    }

    public function test_enabled_schedule_rejects_identical_wake_and_sleep_times(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();

        $this->postJson(route('screens.controls', $screen), [
            'power_schedule_enabled' => true,
            'power_on_time' => '12:23',
            'power_off_time' => '12:23',
        ])->assertUnprocessable()->assertJsonValidationErrors('power_off_time');

        $this->assertSame('06:00', $screen->fresh()->power_on_time);
    }

    public function test_overnight_schedule_is_saved_and_returns_timezone_and_effective_state(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();
        $this->travelTo(Carbon::parse('2026-11-13 23:00:00', 'Asia/Kolkata'));

        $this->postJson(route('screens.controls', $screen), [
            'power_schedule_enabled' => true,
            'power_on_time' => '22:00',
            'power_off_time' => '06:00',
        ])->assertOk()
            ->assertJsonPath('screen.power_on_time', '22:00')
            ->assertJsonPath('screen.power_off_time', '06:00')
            ->assertJsonPath('screen.power_schedule_timezone', 'Asia/Kolkata')
            ->assertJsonPath('screen.is_operating', true);

        $this->assertDatabaseHas('screens', ['id' => $screen->id, 'power_on_time' => '22:00', 'power_off_time' => '06:00']);
    }

    public function test_disabling_schedule_preserves_saved_times_even_if_disabled_fields_are_blank(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();

        $this->postJson(route('screens.controls', $screen), [
            'power_schedule_enabled' => false,
            'power_on_time' => '',
            'power_off_time' => null,
        ])->assertOk()
            ->assertJsonPath('screen.power_schedule_enabled', false)
            ->assertJsonPath('screen.power_on_time', '06:00')
            ->assertJsonPath('screen.power_off_time', '23:00');

        $this->assertDatabaseHas('screens', ['id' => $screen->id, 'power_on_time' => '06:00', 'power_off_time' => '23:00']);
    }

    public function test_editing_screen_metadata_does_not_reset_existing_power_controls(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();
        $screen->update(['is_powered_on' => false, 'power_schedule_enabled' => false]);

        $this->put(route('screens.update', $screen), $this->metadata($screen))->assertSessionHasNoErrors();

        $this->assertFalse($screen->fresh()->is_powered_on);
        $this->assertFalse($screen->fresh()->power_schedule_enabled);
    }

    public function test_screen_form_uses_same_power_schedule_validation_as_controls_endpoint(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();

        $this->put(route('screens.update', $screen), array_merge($this->metadata($screen), [
            'power_schedule_enabled' => true,
            'power_on_time' => '12:23',
            'power_off_time' => '12:23',
        ]))->assertSessionHasErrors('power_off_time');
    }

    public function test_api_changes_effective_playback_at_schedule_boundaries_and_keeps_sleeping_on_unchanged_poll(): void
    {
        $screen = $this->screen();
        $token = $screen->issueToken();
        $this->travelTo(Carbon::parse('2026-11-13 22:59:00', 'Asia/Kolkata'));
        $awake = $this->withToken($token)->getJson('/api/tv/'.$screen->screen_code.'/content')
            ->assertOk()->assertJsonPath('screen.is_operating', true)->json();

        $this->travelTo(Carbon::parse('2026-11-13 23:00:00', 'Asia/Kolkata'));
        $asleep = $this->withToken($token)->getJson('/api/tv/'.$screen->screen_code.'/content?version='.$awake['version'])
            ->assertOk()->assertJsonPath('changed', true)->assertJsonPath('playback', 'standby')
            ->assertJsonPath('screen.is_operating', false)->json();

        $this->withToken($token)->getJson('/api/tv/'.$screen->screen_code.'/content?version='.$asleep['version'])
            ->assertOk()->assertJsonPath('changed', false)->assertJsonPath('playback', 'standby');

        $this->travelTo(Carbon::parse('2026-11-14 06:00:00', 'Asia/Kolkata'));
        $this->withToken($token)->getJson('/api/tv/'.$screen->screen_code.'/content?version='.$asleep['version'])
            ->assertOk()->assertJsonPath('changed', true)->assertJsonPath('screen.is_operating', true);
    }

    public function test_display_views_render_the_shared_timezone_aware_schedule_editor(): void
    {
        $this->actingAs($this->admin());
        $screen = $this->screen();

        foreach ([route('screens.index'), route('screens.show', $screen)] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Daily playback schedule')
                ->assertSee('Wake time')
                ->assertSee('Sleep time')
                ->assertSee('Timezone: Asia/Kolkata')
                ->assertSee('power-schedule.js')
                ->assertSee('power-schedule.css');
        }
    }

    public function test_view_only_user_sees_read_only_schedule_and_cannot_save_it(): void
    {
        $role = Role::query()->create(['name' => 'Viewer', 'slug' => 'viewer']);
        $role->permissions()->create(['name' => 'View displays', 'slug' => 'screens.view', 'group' => 'Screens']);
        $this->actingAs(User::factory()->create(['role_id' => $role->id]));
        $screen = $this->screen();

        $this->get(route('screens.show', $screen))->assertOk()
            ->assertSee('data-can-manage="false"', false)
            ->assertSee('A display manager can change it.');
        $this->postJson(route('screens.controls', $screen), ['power_schedule_enabled' => false])->assertForbidden();
    }

    private function admin(): User
    {
        $role = Role::query()->create(['name' => 'Super Admin', 'slug' => 'super-admin']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function screen(): Screen
    {
        $branch = Branch::query()->create(['branch_code' => 'PWR', 'branch_name' => 'Power test', 'status' => 'active']);
        $location = Location::query()->create([
            'branch_id' => $branch->id, 'location_code' => 'LOBBY', 'location_name' => 'Lobby', 'status' => 'active',
        ]);

        return Screen::query()->create([
            'screen_code' => 'TV-PWR-LOBBY-001',
            'screen_name' => 'Power schedule test',
            'branch_id' => $branch->id,
            'location_id' => $location->id,
            'device_type' => 'Android Smart TV',
            'orientation' => 'landscape',
            'status' => 'active',
            'pairing_code' => Screen::generatePairingCode(),
            'is_powered_on' => true,
            'power_schedule_enabled' => true,
            'power_on_time' => '06:00',
            'power_off_time' => '23:00',
        ]);
    }

    private function metadata(Screen $screen): array
    {
        return [
            'screen_name' => 'Updated display name',
            'branch_id' => $screen->branch_id,
            'location_id' => $screen->location_id,
            'device_type' => $screen->device_type,
            'orientation' => $screen->orientation,
            'status' => $screen->status,
        ];
    }
}
