<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Camera;
use App\Models\CameraAssignment;
use App\Models\Location;
use App\Models\Role;
use App\Models\Screen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CameraModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_cameras(): void
    {
        $this->get('/cameras')->assertRedirect('/login');
        $this->get('/camera-assignments')->assertRedirect('/login');
    }

    public function test_cameras_are_assigned_on_a_display_with_a_layout_and_intervals(): void
    {
        $admin = $this->admin();
        [$first, $second] = $this->screens();
        $password = 'SecretPass99';

        $this->actingAs($admin)->get('/cameras/create')
            ->assertOk()
            ->assertDontSee('Assign to displays');

        $this->actingAs($admin)->post('/cameras', [
            'name' => 'Kitchen',
            'rtsp_url' => 'rtsp://admin:'.$password.'@192.168.1.50:554/Streaming/Channels/102',
            'status' => 'active',
        ])->assertRedirect();

        $kitchen = Camera::query()->where('name', 'Kitchen')->first();
        $this->assertNotNull($kitchen);
        $this->assertSame(0, $kitchen->slots()->count());

        $counter = Camera::query()->create([
            'name' => 'Counter',
            'rtsp_url' => 'rtsp://admin:'.$password.'@192.168.1.51:554/Streaming/Channels/102',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/camera-assignments', [
            'screen_id' => $first->id,
            'layout_key' => 'single',
            'status' => 'active',
            'slots' => [
                'zone_1' => [
                    ['camera_id' => $kitchen->id, 'interval_seconds' => 10],
                    ['camera_id' => $counter->id, 'interval_seconds' => 20],
                ],
            ],
        ])->assertRedirect();

        $assignment = CameraAssignment::query()->first();
        $this->assertSame('single', $assignment->layout_key);
        $this->assertSame(
            [10, 20],
            $assignment->slots()->orderBy('position')->pluck('interval_seconds')->map(fn ($seconds) => (int) $seconds)->all()
        );

        $this->get('/tv/'.$first->screen_code.'/camera')
            ->assertOk()
            ->assertSee('Kitchen')
            ->assertSee('Counter')
            ->assertDontSee($password);

        $this->get('/tv/'.$second->screen_code.'/camera')
            ->assertOk()
            ->assertSee('No active camera assignment');

        $this->actingAs($admin)->get('/camera-assignments/'.$assignment->id)
            ->assertOk()
            ->assertSee('Kitchen')
            ->assertSee('Counter')
            ->assertDontSee($password);

        $this->actingAs($admin)->post('/camera-assignments', [
            'screen_id' => $first->id,
            'layout_key' => 'columns',
            'status' => 'active',
            'slots' => [
                'zone_1' => [['camera_id' => $kitchen->id, 'interval_seconds' => 12]],
                'zone_2' => [['camera_id' => $counter->id, 'interval_seconds' => 18]],
            ],
        ])->assertSessionHasErrors('screen_id');
    }

    public function test_a_bad_address_is_rejected_and_a_closed_port_is_stored_on_check(): void
    {
        $admin = $this->admin();
        config(['cameras.probe_timeout_seconds' => 2]);

        $this->actingAs($admin)->post('/cameras', [
            'name' => 'Door',
            'rtsp_url' => 'http://192.168.1.50/live',
            'status' => 'active',
        ])->assertSessionHasErrors('rtsp_url');

        $camera = Camera::query()->create([
            'name' => 'Door',
            'rtsp_url' => 'rtsp://admin:SecretPass99@127.0.0.1:1/live',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/cameras/'.$camera->id.'/check')
            ->assertRedirect()
            ->assertSessionHas('error');

        $camera->refresh();
        $this->assertFalse($camera->last_check_ok);
        $this->assertNotNull($camera->last_checked_at);
        $this->assertStringNotContainsString('SecretPass99', (string) $camera->last_check_message);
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
     * @return array{0: Screen, 1: Screen}
     */
    private function screens(): array
    {
        $branch = Branch::query()->create([
            'branch_code' => 'CBE',
            'branch_name' => 'Coimbatore',
            'status' => 'active',
        ]);
        $location = Location::query()->create([
            'branch_id' => $branch->id,
            'location_code' => 'KIT',
            'location_name' => 'Kitchen',
            'status' => 'active',
        ]);

        return [
            $this->screen($branch, $location, 'TV-CBE-KIT-001'),
            $this->screen($branch, $location, 'TV-CBE-KIT-002'),
        ];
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
}
