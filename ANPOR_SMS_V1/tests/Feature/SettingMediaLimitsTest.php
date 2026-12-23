<?php

namespace Tests\Feature;

use App\Http\Requests\Admin\MediaRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\MediaStorage;
use App\Support\SettingsStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SettingMediaLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_kb_limits_are_displayed_as_mb(): void
    {
        SettingsStore::set('max_image_kb', 10240);
        SettingsStore::set('max_video_kb', 204800);

        $this->actingAs($this->admin())->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Max Image Size (MB)')
            ->assertSee('Max Video Size (MB)')
            ->assertSee('name="max_image_mb"', false)
            ->assertSee('name="max_video_mb"', false)
            ->assertDontSee('Max Image Size (KB)')
            ->assertDontSee('Max Video Size (KB)')
            ->assertViewHas('settings', fn (array $settings) =>
                $settings['max_image_mb'] == 10 && $settings['max_video_mb'] == 200
            );
    }

    public function test_whole_and_fractional_mb_values_are_saved_as_compatible_kb_limits(): void
    {
        $this->actingAs($this->admin())->from(route('settings.edit'))
            ->put(route('settings.update'), $this->payload(5.5, 100.25))
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', ['key' => 'max_image_kb', 'value' => '5632']);
        $this->assertDatabaseHas('settings', ['key' => 'max_video_kb', 'value' => '102656']);
        $this->assertDatabaseMissing('settings', ['key' => 'max_image_mb']);
        $this->assertDatabaseMissing('settings', ['key' => 'max_video_mb']);

        $this->get(route('settings.edit'))->assertViewHas('settings', fn (array $settings) =>
            $settings['max_image_mb'] == 5.5 && $settings['max_video_mb'] == 100.25
        );
    }

    public function test_existing_fractional_mb_limits_survive_an_unchanged_save(): void
    {
        SettingsStore::set('max_image_kb', 101);
        SettingsStore::set('max_video_kb', 1001);
        $this->actingAs($this->admin());
        $settings = $this->get(route('settings.edit'))->assertOk()->viewData('settings');

        $this->put(route('settings.update'), $settings)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', ['key' => 'max_image_kb', 'value' => '101']);
        $this->assertDatabaseHas('settings', ['key' => 'max_video_kb', 'value' => '1001']);
    }

    public function test_out_of_range_mb_limits_are_rejected_without_changing_settings(): void
    {
        SettingsStore::set('max_image_kb', 10240);
        SettingsStore::set('max_video_kb', 204800);
        $this->actingAs($this->admin());

        foreach ([$this->payload(0, 0), $this->payload(100.01, 2048.01), $this->payload('invalid', 'invalid')] as $payload) {
            $this->put(route('settings.update'), $payload)
                ->assertSessionHasErrors(['max_image_mb', 'max_video_mb']);
        }

        $this->assertDatabaseHas('settings', ['key' => 'max_image_kb', 'value' => '10240']);
        $this->assertDatabaseHas('settings', ['key' => 'max_video_kb', 'value' => '204800']);
    }

    public function test_maximum_mb_limits_are_accepted_and_kept_in_kb_for_upload_validation(): void
    {
        $this->actingAs($this->admin())->put(route('settings.update'), $this->payload(100, 2048))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', ['key' => 'max_image_kb', 'value' => '102400']);
        $this->assertDatabaseHas('settings', ['key' => 'max_video_kb', 'value' => '2097152']);
        $this->assertContains('max:2097152', (new MediaRequest)->rules()['file']);
    }

    public function test_mb_image_limit_is_enforced_at_the_upload_boundary(): void
    {
        $this->actingAs($this->admin())->put(route('settings.update'), $this->payload(1, 2))
            ->assertSessionHasNoErrors();
        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jC1sAAAAASUVORK5CYII=');
        $allowed = UploadedFile::fake()->createWithContent('allowed.png', $imageContent)->size(1024);
        $oversized = UploadedFile::fake()->createWithContent('oversized.png', $imageContent)->size(1025);

        $this->assertSame('image', app(MediaStorage::class)->inspect($allowed)['type']);

        try {
            app(MediaStorage::class)->inspect($oversized);
            $this->fail('An image exceeding the configured MB limit was accepted.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('1 MB', $exception->errors()['file'][0]);
        }
    }

    private function admin(): User
    {
        $role = Role::query()->create(['name' => 'Super Admin', 'slug' => 'super-admin']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    private function payload(mixed $imageMb, mixed $videoMb): array
    {
        return [
            'organization_name' => 'Annapoorna',
            'offline_after_seconds' => 90,
            'default_image_duration' => 10,
            'max_image_mb' => $imageMb,
            'max_video_mb' => $videoMb,
            'default_playlist_id' => null,
            'default_playback_rule' => 'interleave_with_default',
        ];
    }
}
