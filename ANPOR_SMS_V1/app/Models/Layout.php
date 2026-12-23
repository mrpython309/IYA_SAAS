<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Layout extends Model
{
    use HasActiveStatus, HasFactory;

    protected $fillable = [
        'uuid',
        'name',
        'type',
        'orientation',
        'resolution',
        'template_key',
        'zones',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'zones' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Layout $layout) {
            if (empty($layout->uuid)) {
                $layout->uuid = (string) Str::uuid();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ScreenAssignment::class);
    }

    public function zoneCount(): int
    {
        return is_array($this->zones) ? count($this->zones) : 0;
    }

    public function isLandscape(): bool
    {
        return strtolower($this->orientation) === 'landscape';
    }

    public function isPortrait(): bool
    {
        return strtolower($this->orientation) === 'portrait';
    }

    /**
     * Predefined Layout Templates matching Zeetaminds interface (Image 1 & Image 2)
     */
    public static function getTemplateDefinitions(): array
    {
        return [
            // 1. Landscape 1 Zone + Bottom Ticker (Card 2 in Image 1)
            'landscape_ticker' => [
                'name' => 'Landscape Single Zone + Ticker',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Main content area with horizontal bottom ticker bar',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Main Zone', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 84, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Ticker', 'x' => 0, 'y' => 84, 'width' => 100, 'height' => 16, 'playlist_id' => null],
                ],
            ],

            // 2. Landscape 1 Left + 2 Right (Card 3 in Image 1)
            'landscape_1left_2right' => [
                'name' => 'Landscape 1 Left + 2 Right',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Tall left half zone and two stacked right zones',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Left Main', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 100, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Right Top', 'x' => 50, 'y' => 0, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_3', 'name' => 'Right Bottom', 'x' => 50, 'y' => 50, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                ],
            ],

            // 3. Landscape 2 Vertical Zones Unequal (Card 4 in Image 1)
            'landscape_2col_unequal' => [
                'name' => 'Landscape 2 Columns (65/35)',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Two vertical columns with 65% left and 35% right',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Left Main (65%)', 'x' => 0, 'y' => 0, 'width' => 65, 'height' => 100, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Right Sidebar (35%)', 'x' => 65, 'y' => 0, 'width' => 35, 'height' => 100, 'playlist_id' => null],
                ],
            ],

            // 4. Landscape 2 Horizontal Zones (Card 5 in Image 1)
            'landscape_2row' => [
                'name' => 'Landscape 2 Rows (70/30)',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Top area 70% and bottom area 30%',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Area (70%)', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 70, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Area (30%)', 'x' => 0, 'y' => 70, 'width' => 100, 'height' => 30, 'playlist_id' => null],
                ],
            ],

            // 5. Portrait Single Zone (Card 6 in Image 1)
            'portrait_single' => [
                'name' => 'Portrait Full Screen',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Full screen single vertical zone',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Full Screen', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 100, 'playlist_id' => null],
                ],
            ],

            // 6. Portrait 1 Zone + Bottom Ticker (Card 7 in Image 1)
            'portrait_ticker' => [
                'name' => 'Portrait 1 Zone + Ticker',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Portrait main area with bottom ticker strip',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Portrait Main', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 88, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Ticker', 'x' => 0, 'y' => 88, 'width' => 100, 'height' => 12, 'playlist_id' => null],
                ],
            ],

            // 7. Portrait 2 Rows Equal (Card 8 in Image 1)
            'portrait_2row_equal' => [
                'name' => 'Portrait 2 Rows (50/50)',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Two equal stacked vertical halves',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Half', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Half', 'x' => 0, 'y' => 50, 'width' => 100, 'height' => 50, 'playlist_id' => null],
                ],
            ],

            // 8. Landscape 2 Columns Equal (Card 1 in Image 2)
            'landscape_2col_equal' => [
                'name' => 'Landscape 2 Columns (50/50)',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Two equal side-by-side vertical columns',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Left Half', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 100, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Right Half', 'x' => 50, 'y' => 0, 'width' => 50, 'height' => 100, 'playlist_id' => null],
                ],
            ],

            // 9. Portrait 1 Top + 2 Bottom Columns (Card 2 in Image 2)
            'portrait_1top_2bottom' => [
                'name' => 'Portrait 1 Top + 2 Bottom',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Top banner zone with two bottom side-by-side columns',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Banner', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 45, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Left', 'x' => 0, 'y' => 45, 'width' => 50, 'height' => 55, 'playlist_id' => null],
                    ['id' => 'zone_3', 'name' => 'Bottom Right', 'x' => 50, 'y' => 45, 'width' => 50, 'height' => 55, 'playlist_id' => null],
                ],
            ],

            // 10. Portrait 3 Rows Stacked (Card 3 in Image 2)
            'portrait_3row' => [
                'name' => 'Portrait 3 Rows Stacked',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Three equal horizontal rows stacked vertically',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Row', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 33.33, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Middle Row', 'x' => 0, 'y' => 33.33, 'width' => 100, 'height' => 33.33, 'playlist_id' => null],
                    ['id' => 'zone_3', 'name' => 'Bottom Row', 'x' => 0, 'y' => 66.66, 'width' => 100, 'height' => 33.34, 'playlist_id' => null],
                ],
            ],

            // 11. Portrait 4 Zones Grid (Card 4 in Image 2)
            'portrait_4grid' => [
                'name' => 'Portrait 4 Zones (2x2 Grid)',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Four quadrant zones in portrait orientation',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Left', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Top Right', 'x' => 50, 'y' => 0, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_3', 'name' => 'Bottom Left', 'x' => 0, 'y' => 50, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_4', 'name' => 'Bottom Right', 'x' => 50, 'y' => 50, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                ],
            ],

            // 12. Portrait 2 Rows (Top 70% / Bottom 30%) (Card 5 in Image 2)
            'portrait_2row_70_30' => [
                'name' => 'Portrait 2 Rows (70/30)',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Large top zone 70% and smaller bottom zone 30%',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Main (70%)', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 70, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Sub (30%)', 'x' => 0, 'y' => 70, 'width' => 100, 'height' => 30, 'playlist_id' => null],
                ],
            ],

            // 13. Portrait 2 Rows (Top 40% / Bottom 60%) (Card 6 in Image 2)
            'portrait_2row_40_60' => [
                'name' => 'Portrait 2 Rows (40/60)',
                'type' => 'PORTRAIT',
                'orientation' => 'portrait',
                'resolution' => '1080x1920',
                'description' => 'Top zone 40% and larger bottom zone 60%',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Header (40%)', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 40, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Bottom Main (60%)', 'x' => 0, 'y' => 40, 'width' => 100, 'height' => 60, 'playlist_id' => null],
                ],
            ],

            // 14. Landscape 3 Columns
            'landscape_3col' => [
                'name' => 'Landscape 3 Columns',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Three equal vertical columns side by side',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Left Column', 'x' => 0, 'y' => 0, 'width' => 33.33, 'height' => 100, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Middle Column', 'x' => 33.33, 'y' => 0, 'width' => 33.33, 'height' => 100, 'playlist_id' => null],
                    ['id' => 'zone_3', 'name' => 'Right Column', 'x' => 66.66, 'y' => 0, 'width' => 33.34, 'height' => 100, 'playlist_id' => null],
                ],
            ],

            // 15. Landscape 4 Zones (2x2 Grid)
            'landscape_4grid' => [
                'name' => 'Landscape 4 Zones (2x2 Grid)',
                'type' => 'LANDSCAPE',
                'orientation' => 'landscape',
                'resolution' => '1920x1080',
                'description' => 'Four quadrants in landscape orientation',
                'zones' => [
                    ['id' => 'zone_1', 'name' => 'Top Left', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_2', 'name' => 'Top Right', 'x' => 50, 'y' => 0, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_3', 'name' => 'Bottom Left', 'x' => 0, 'y' => 50, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                    ['id' => 'zone_4', 'name' => 'Bottom Right', 'x' => 50, 'y' => 50, 'width' => 50, 'height' => 50, 'playlist_id' => null],
                ],
            ],
        ];
    }
}
