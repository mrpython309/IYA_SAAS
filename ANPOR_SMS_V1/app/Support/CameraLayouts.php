<?php

namespace App\Support;

class CameraLayouts
{
    /**
     * @return array<string, array{name: string, zones: array<int, array{key: string, name: string, x: float, y: float, width: float, height: float}>}>
     */
    public static function all(): array
    {
        return [
            'single' => [
                'name' => 'Full screen',
                'zones' => [
                    ['key' => 'zone_1', 'name' => 'Full screen', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 100],
                ],
            ],
            'columns' => [
                'name' => '2 columns',
                'zones' => [
                    ['key' => 'zone_1', 'name' => 'Left', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 100],
                    ['key' => 'zone_2', 'name' => 'Right', 'x' => 50, 'y' => 0, 'width' => 50, 'height' => 100],
                ],
            ],
            'rows' => [
                'name' => '2 rows',
                'zones' => [
                    ['key' => 'zone_1', 'name' => 'Top', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 50],
                    ['key' => 'zone_2', 'name' => 'Bottom', 'x' => 0, 'y' => 50, 'width' => 100, 'height' => 50],
                ],
            ],
            'grid' => [
                'name' => '4 grid',
                'zones' => [
                    ['key' => 'zone_1', 'name' => 'Top left', 'x' => 0, 'y' => 0, 'width' => 50, 'height' => 50],
                    ['key' => 'zone_2', 'name' => 'Top right', 'x' => 50, 'y' => 0, 'width' => 50, 'height' => 50],
                    ['key' => 'zone_3', 'name' => 'Bottom left', 'x' => 0, 'y' => 50, 'width' => 50, 'height' => 50],
                    ['key' => 'zone_4', 'name' => 'Bottom right', 'x' => 50, 'y' => 50, 'width' => 50, 'height' => 50],
                ],
            ],
        ];
    }

    /**
     * @return array{name: string, zones: array<int, array{key: string, name: string, x: float, y: float, width: float, height: float}>}|null
     */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
