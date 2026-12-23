<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Location;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Schedule;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Models\User;
use App\Support\SettingsStore;
use Illuminate\Database\Seeder;

class ZeetamindsSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->first();
        if (! $admin) {
            return;
        }

        // 1. Branches
        $branchData = [
            ['branch_code' => 'CMN', 'branch_name' => 'Coimbatore Main (CMN)', 'status' => 'active'],
            ['branch_code' => 'AVN', 'branch_name' => 'Avinashi Bypass (AVN)', 'status' => 'active'],
            ['branch_code' => 'KGM', 'branch_name' => 'Kaniyur Toll (KGM)', 'status' => 'active'],
            ['branch_code' => 'KOMP', 'branch_name' => 'Kalliyana Mandapam (KOMP)', 'status' => 'active'],
            ['branch_code' => 'PRZ', 'branch_name' => 'RS Puram (PRZ)', 'status' => 'active'],
            ['branch_code' => 'APT', 'branch_name' => 'Airport Junction (APT)', 'status' => 'active'],
        ];

        $branches = [];
        foreach ($branchData as $b) {
            $branches[$b['branch_code']] = Branch::query()->updateOrCreate(
                ['branch_code' => $b['branch_code']],
                $b
            );
        }

        // 2. Locations
        $locationData = [
            ['code' => 'CMN-LAN', 'name' => 'Lan Counter', 'branch' => 'CMN'],
            ['code' => 'CMN-PRO', 'name' => 'Promotions Desk', 'branch' => 'CMN'],
            ['code' => 'AVN-RES', 'name' => 'Restaurant First Floor', 'branch' => 'AVN'],
            ['code' => 'KGM-DIN', 'name' => 'Dining Hall', 'branch' => 'KGM'],
            ['code' => 'KOMP-GF', 'name' => 'Ground Floor Dining', 'branch' => 'KOMP'],
            ['code' => 'KOMP-FF', 'name' => 'First Floor Restaurant', 'branch' => 'KOMP'],
            ['code' => 'KOMP-SWT', 'name' => 'Sweets & Bakery Counter', 'branch' => 'KOMP'],
            ['code' => 'PRZ-MAIN', 'name' => 'Main Dining Hall', 'branch' => 'PRZ'],
            ['code' => 'APT-VIP', 'name' => 'Lounge & Counter', 'branch' => 'APT'],
        ];

        $locations = [];
        foreach ($locationData as $l) {
            $branch = $branches[$l['branch']];
            $locations[$l['code']] = Location::query()->updateOrCreate(
                ['location_code' => $l['code']],
                [
                    'branch_id' => $branch->id,
                    'location_name' => $l['name'],
                    'location_code' => $l['code'],
                    'status' => 'active',
                ]
            );
        }

        // 3. Media Items
        $mediaList = [
            ['name' => 'Daily Lunch - 12th Oct Monday.jpeg', 'type' => 'image', 'mime' => 'image/jpeg'],
            ['name' => 'Chat Menu.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA DRY JAMOON REEL - OCT 2025.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA SWEETS JALEBI MAKING REEL - JULY 2026.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA TRENDING REEL FINAL - AUG 2026.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA MAYBE ONE MORE REEL - FEB 2026.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA BAKLAVA REEL - JUN 2025_3_prob4.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA LADDU MAKING REEL - OCT 2025.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'BAK - ANNAPOORNA PREMIUM ASSORTED LADDU REEL - OCT 2025.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'NIT - Special Breakfast Dosa.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
            ['name' => 'NIT - Evening Filter Coffee Combo.jpeg', 'type' => 'image', 'mime' => 'image/jpeg'],
            ['name' => 'NIT - Traditional Thali Promo.mp4', 'type' => 'video', 'mime' => 'video/mp4'],
        ];

        $mediaModels = [];
        foreach ($mediaList as $m) {
            $mediaModels[$m['name']] = Media::query()->updateOrCreate(
                ['name' => $m['name']],
                [
                    'uuid' => (string) \Illuminate\Support\Str::uuid(),
                    'file_path' => 'media/sample.mp4',
                    'disk' => 'public',
                    'type' => $m['type'],
                    'mime_type' => $m['mime'],
                    'file_size' => 1024 * 1024 * rand(4, 45),
                    'duration_seconds' => $m['type'] === 'video' ? rand(15, 60) : null,
                    'status' => 'active',
                    'uploaded_by' => $admin->id,
                ]
            );
        }

        // 4. Playlists
        $playlistNames = [
            'NIT.RESTAURANT',
            'CMN - POR - AD',
            'NIT-DEFAULT - SWEET',
            'CMN - LAN - MENU',
            'NIT-Daily Lunch Menu',
            'NIT-DEFAULT REST',
            'NIT-LUNCH 12 - 3 PM',
            'NIT-DINNER 6-10 PM',
            'NIT-Breakfast 6-10 AM',
        ];

        $playlists = [];
        foreach ($playlistNames as $name) {
            $playlist = Playlist::query()->updateOrCreate(
                ['name' => $name],
                [
                    'description' => 'Zeetaminds synchronized playlist for '.$name,
                    'is_direct' => false,
                    'status' => 'active',
                    'created_by' => $admin->id,
                ]
            );

            // Seed 3-5 playlist items
            if ($playlist->items()->count() === 0) {
                $order = 1;
                $sampleMedia = array_values($mediaModels);
                shuffle($sampleMedia);
                foreach (array_slice($sampleMedia, 0, rand(3, 5)) as $m) {
                    PlaylistItem::query()->create([
                        'playlist_id' => $playlist->id,
                        'media_id' => $m->id,
                        'display_order' => $order++,
                        'duration_seconds' => $m->type === 'video' ? $m->duration_seconds : 10,
                    ]);
                }
            }
            $playlists[$name] = $playlist;
        }

        // Set Default Playlist
        if (isset($playlists['NIT-DEFAULT - SWEET'])) {
            SettingsStore::set('default_playlist_id', (string) $playlists['NIT-DEFAULT - SWEET']->id);
        }

        // 5. Screens
        $screenList = [
            ['code' => 'CMN - LAN - DISPLAY', 'name' => 'CMN Lan Main Counter', 'branch' => 'CMN', 'loc' => 'CMN-LAN', 'seen' => now()->subMinutes(2), 'playlist' => 'CMN - LAN - MENU'],
            ['code' => 'CMN - PRO - DISPLAY', 'name' => 'CMN Entrance Promotions', 'branch' => 'CMN', 'loc' => 'CMN-PRO', 'seen' => now()->subMinutes(1), 'playlist' => 'CMN - POR - AD'],
            ['code' => 'AVINASHI BYEPASS - RES FF 2', 'name' => 'Avinashi First Floor Screen 2', 'branch' => 'AVN', 'loc' => 'AVN-RES', 'seen' => now()->subHours(16), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'KGM - DIS 5', 'name' => 'Kaniyur Toll Display 5', 'branch' => 'KGM', 'loc' => 'KGM-DIN', 'seen' => now()->subHours(12), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'KGM - DIS 4', 'name' => 'Kaniyur Toll Display 4', 'branch' => 'KGM', 'loc' => 'KGM-DIN', 'seen' => now()->subHours(12), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'KOMP-GF-TV1', 'name' => 'KOMP Ground Floor TV 1', 'branch' => 'KOMP', 'loc' => 'KOMP-GF', 'seen' => now()->subSeconds(30), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'KOMP-FF-TV1', 'name' => 'KOMP First Floor TV 1', 'branch' => 'KOMP', 'loc' => 'KOMP-FF', 'seen' => now()->subDays(7), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'KOMP-FF-TV2', 'name' => 'KOMP First Floor TV 2', 'branch' => 'KOMP', 'loc' => 'KOMP-FF', 'seen' => now()->subDays(9), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'KOMP-SWEET-TV1', 'name' => 'KOMP Sweet Stall TV 1', 'branch' => 'KOMP', 'loc' => 'KOMP-SWT', 'seen' => now()->subMinutes(3), 'playlist' => 'NIT-DEFAULT - SWEET'],
            ['code' => 'KOMP-SWEET-TV2', 'name' => 'KOMP Sweet Stall TV 2', 'branch' => 'KOMP', 'loc' => 'KOMP-SWT', 'seen' => now()->subMinutes(4), 'playlist' => 'NIT-DEFAULT - SWEET'],
            ['code' => 'KOMP-GF-TV2', 'name' => 'KOMP Ground Floor TV 2', 'branch' => 'KOMP', 'loc' => 'KOMP-GF', 'seen' => now()->subSeconds(45), 'playlist' => 'NIT.RESTAURANT'],
            ['code' => 'PRZ - DISPLAY - 2', 'name' => 'RS Puram Display 2', 'branch' => 'PRZ', 'loc' => 'PRZ-MAIN', 'seen' => now()->subDays(2), 'playlist' => 'NIT-Daily Lunch Menu'],
            ['code' => 'PRZ - DISPLAY - 5', 'name' => 'RS Puram Display 5', 'branch' => 'PRZ', 'loc' => 'PRZ-MAIN', 'seen' => now()->subHours(3), 'playlist' => 'NIT-LUNCH 12 - 3 PM'],
            ['code' => 'AIRPORT - DISPLAY 3', 'name' => 'Airport Junction Display 3', 'branch' => 'APT', 'loc' => 'APT-VIP', 'seen' => now()->subMinutes(10), 'playlist' => 'NIT-DINNER 6-10 PM'],
        ];

        foreach ($screenList as $s) {
            $branch = $branches[$s['branch']];
            $location = $locations[$s['loc']];
            $screen = Screen::query()->updateOrCreate(
                ['screen_code' => $s['code']],
                [
                    'branch_id' => $branch->id,
                    'location_id' => $location->id,
                    'screen_name' => $s['name'],
                    'device_type' => 'Android Smart TV',
                    'orientation' => 'landscape',
                    'status' => 'active',
                    'pairing_code' => Screen::generatePairingCode(),
                    'last_seen_at' => $s['seen'],
                    'audio_enabled' => false,
                ]
            );

            // Assign playlist
            if (isset($playlists[$s['playlist']])) {
                $pl = $playlists[$s['playlist']];
                $assignment = ScreenAssignment::query()->updateOrCreate(
                    [
                        'scope' => 'screen',
                        'screen_id' => $screen->id,
                    ],
                    [
                        'branch_id' => $branch->id,
                        'location_id' => $location->id,
                        'playlist_id' => $pl->id,
                        'priority' => 300,
                        'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
                        'return_to_default' => true,
                        'status' => 'active',
                        'assigned_by' => $admin->id,
                        'published_at' => now()->subDays(rand(1, 20)),
                    ]
                );

                // For some screens, add schedule
                if (in_array($s['code'], ['PRZ - DISPLAY - 5', 'PRZ - DISPLAY - 2', 'AIRPORT - DISPLAY 3'])) {
                    Schedule::query()->updateOrCreate(
                        ['screen_assignment_id' => $assignment->id],
                        [
                            'name' => $s['code'].' Schedule',
                            'start_time' => '10:00:00',
                            'end_time' => '22:30:00',
                            'status' => 'active',
                            'created_by' => $admin->id,
                        ]
                    );
                }
            }
        }
    }
}
