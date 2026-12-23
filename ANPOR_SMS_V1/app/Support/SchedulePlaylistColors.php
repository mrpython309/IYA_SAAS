<?php

namespace App\Support;

class SchedulePlaylistColors
{
    public const PALETTE = [
        '#7dd3fc', '#fca5a5', '#a7f3d0', '#fef08a', '#e9d5ff', '#fed7aa',
        '#f9a8d4', '#bef264', '#bfa084', '#a5b4fc', '#5eead4', '#fcd34d',
    ];

    public static function apply(array $items): array
    {
        $keys = [];
        $colors = [];
        $used = [];

        // Reserve saved colors before assigning colors to missing or conflicting entries.
        foreach ($items as $index => $item) {
            $key = ! empty($item['playlist_id']) ? 'playlist:'.$item['playlist_id'] : 'item:'.$index;
            $keys[$index] = $key;
            $color = self::normalize($item['color'] ?? null);

            if ($color && ! isset($colors[$key]) && ! isset($used[$color])) {
                $colors[$key] = $color;
                $used[$color] = true;
            }
        }

        $candidates = array_diff_key(array_flip(self::PALETTE), $used);
        $step = 0;

        foreach ($items as $index => $item) {
            $key = $keys[$index];
            if (! isset($colors[$key])) {
                $color = array_key_first($candidates);
                if ($color !== null) {
                    unset($candidates[$color]);
                } else {
                    do {
                        $color = sprintf('#%06x', (0x91c9ac + $step++ * 0x9e3779) & 0xffffff);
                    } while (isset($used[$color]));
                }
                $colors[$key] = $color;
                $used[$color] = true;
            }

            $items[$index]['color'] = $colors[$key];
        }

        return $items;
    }

    public static function textColor(string $color): string
    {
        $channels = array_map(static function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($color, 1), 2));

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance > 0.179 ? '#000000' : '#ffffff';
    }

    private static function normalize(?string $color): ?string
    {
        $color = strtolower(trim((string) $color));
        if (preg_match('/^#[0-9a-f]{6}$/D', $color)) {
            return $color;
        }

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/D', $color, $matches)) {
            return '#'.str_repeat($matches[1], 2).str_repeat($matches[2], 2).str_repeat($matches[3], 2);
        }

        return null;
    }
}
