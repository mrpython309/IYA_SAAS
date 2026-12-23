<?php

namespace App\Support;

class MediaProbe
{
    /**
     * @return array{0: ?int, 1: ?int}
     */
    public static function imageSize(string $path): array
    {
        $info = @getimagesize($path);

        if ($info === false) {
            return [null, null];
        }

        return [(int) $info[0], (int) $info[1]];
    }

    public static function duration(string $path, string $extension): ?int
    {
        if ($extension !== 'mp4' || ! is_file($path)) {
            return null;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            $seconds = self::mp4Seconds($handle, (int) (filesize($path) ?: 0));
        } finally {
            fclose($handle);
        }

        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        return max(1, (int) round($seconds));
    }

    /**
     * Fragmented MP4 (moof/mdat) stores 0 in mvhd. The playable length is the
     * sum of sample durations in each track fragment, in that track's timescale.
     */
    private static function mp4Seconds($handle, int $fileSize): ?float
    {
        if ($fileSize < 8) {
            return null;
        }

        $state = [
            'movieTimescale' => 0,
            'movieDuration' => 0,
            'fragmentDuration' => 0,
            'currentTrackId' => null,
            'pendingTimescale' => 0,
            'pendingHeaderUnits' => 0,
            'fragmentTrackId' => null,
            'fragmentDefaultDuration' => 0,
            'trex' => [],
            'tracks' => [],
        ];

        self::walkBoxes($handle, 0, $fileSize, $state);

        if ($state['movieDuration'] > 0 && $state['movieTimescale'] > 0) {
            return $state['movieDuration'] / $state['movieTimescale'];
        }

        if ($state['fragmentDuration'] > 0 && $state['movieTimescale'] > 0) {
            return $state['fragmentDuration'] / $state['movieTimescale'];
        }

        $best = 0.0;
        foreach ($state['tracks'] as $track) {
            $units = $track['fragmentUnits'] > 0
                ? $track['fragmentUnits']
                : ($track['sttsUnits'] > 0 ? $track['sttsUnits'] : $track['headerUnits']);
            if ($units > 0 && $track['timescale'] > 0) {
                $best = max($best, $units / $track['timescale']);
            }
        }

        return $best > 0 ? $best : null;
    }

    /**
     * @param  resource  $handle
     * @param  array<string, mixed>  $state
     */
    private static function walkBoxes($handle, int $start, int $end, array &$state): void
    {
        if (fseek($handle, $start) !== 0) {
            return;
        }

        $guard = 0;
        while ($guard++ < 100000) {
            $position = ftell($handle);
            if ($position === false || $position + 8 > $end) {
                return;
            }

            $header = fread($handle, 8);
            if ($header === false || strlen($header) < 8) {
                return;
            }

            $size = self::u32($header, 0);
            $type = substr($header, 4, 4);
            $headerSize = 8;

            if ($size === 1) {
                $large = fread($handle, 8);
                if ($large === false || strlen($large) < 8) {
                    return;
                }
                $size = self::u64($large, 0);
                $headerSize = 16;
            } elseif ($size === 0) {
                $size = $end - $position;
            }

            if ($size < $headerSize) {
                return;
            }

            $boxEnd = min($position + $size, $end);
            if ($boxEnd <= $position) {
                return;
            }

            if (isset(self::containers()[$type])) {
                if ($type === 'trak') {
                    $previous = $state['currentTrackId'];
                    $state['currentTrackId'] = null;
                    $state['pendingTimescale'] = 0;
                    $state['pendingHeaderUnits'] = 0;
                    self::walkBoxes($handle, $position + $headerSize, $boxEnd, $state);
                    $state['currentTrackId'] = $previous;
                } elseif ($type === 'traf') {
                    $previousId = $state['fragmentTrackId'];
                    $previousDuration = $state['fragmentDefaultDuration'];
                    $state['fragmentTrackId'] = null;
                    $state['fragmentDefaultDuration'] = 0;
                    self::walkBoxes($handle, $position + $headerSize, $boxEnd, $state);
                    $state['fragmentTrackId'] = $previousId;
                    $state['fragmentDefaultDuration'] = $previousDuration;
                } else {
                    self::walkBoxes($handle, $position + $headerSize, $boxEnd, $state);
                }

                fseek($handle, $boxEnd);
                continue;
            }

            $payloadLength = $boxEnd - ($position + $headerSize);
            if (isset(self::leaves()[$type]) && $payloadLength > 0 && $payloadLength <= 8000000) {
                $payload = fread($handle, $payloadLength);
                if (is_string($payload) && $payload !== '') {
                    self::consumeBox($type, $payload, $state);
                }
            }

            fseek($handle, $boxEnd);
        }
    }

    /**
     * @return array<string, true>
     */
    private static function containers(): array
    {
        return [
            'moov' => true,
            'trak' => true,
            'mdia' => true,
            'minf' => true,
            'stbl' => true,
            'mvex' => true,
            'moof' => true,
            'traf' => true,
        ];
    }

    /**
     * @return array<string, true>
     */
    private static function leaves(): array
    {
        return [
            'mvhd' => true,
            'mdhd' => true,
            'tkhd' => true,
            'mehd' => true,
            'trex' => true,
            'tfhd' => true,
            'trun' => true,
            'stts' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function consumeBox(string $type, string $payload, array &$state): void
    {
        if ($type === 'mvhd') {
            [$timescale, $duration] = self::mediaTiming($payload);
            if ($timescale > 0) {
                $state['movieTimescale'] = $timescale;
                $state['movieDuration'] = $duration;
            }

            return;
        }

        if ($type === 'mehd') {
            $version = ord($payload[0] ?? "\0");
            $state['fragmentDuration'] = $version === 1 ? self::u64($payload, 4) : self::u32($payload, 4);

            return;
        }

        if ($type === 'tkhd') {
            $version = ord($payload[0] ?? "\0");
            $trackId = $version === 1 ? self::u32($payload, 20) : self::u32($payload, 12);
            if ($trackId > 0) {
                $state['currentTrackId'] = $trackId;
                self::ensureTrack($state, $trackId);
                if ($state['pendingTimescale'] > 0) {
                    $state['tracks'][$trackId]['timescale'] = $state['pendingTimescale'];
                    $state['tracks'][$trackId]['headerUnits'] = $state['pendingHeaderUnits'];
                    $state['pendingTimescale'] = 0;
                    $state['pendingHeaderUnits'] = 0;
                }
            }

            return;
        }

        if ($type === 'mdhd') {
            [$timescale, $duration] = self::mediaTiming($payload);
            $trackId = $state['currentTrackId'];
            if ($trackId) {
                self::ensureTrack($state, $trackId);
                $state['tracks'][$trackId]['timescale'] = $timescale;
                $state['tracks'][$trackId]['headerUnits'] = $duration;
            } else {
                $state['pendingTimescale'] = $timescale;
                $state['pendingHeaderUnits'] = $duration;
            }

            return;
        }

        if ($type === 'trex') {
            $trackId = self::u32($payload, 4);
            if ($trackId > 0) {
                $state['trex'][$trackId] = self::u32($payload, 12);
            }

            return;
        }

        if ($type === 'tfhd') {
            $flags = self::u32($payload, 0) & 0xffffff;
            $trackId = self::u32($payload, 4);
            $offset = 8;
            if ($flags & 0x000001) {
                $offset += 8;
            }
            if ($flags & 0x000002) {
                $offset += 4;
            }

            $defaultDuration = $state['trex'][$trackId] ?? 0;
            if ($flags & 0x000008) {
                $defaultDuration = self::u32($payload, $offset);
            }

            $state['fragmentTrackId'] = $trackId;
            $state['fragmentDefaultDuration'] = ($flags & 0x010000) ? 0 : $defaultDuration;

            return;
        }

        if ($type === 'trun') {
            $trackId = $state['fragmentTrackId'];
            if (! $trackId) {
                return;
            }

            $flags = self::u32($payload, 0) & 0xffffff;
            $sampleCount = self::u32($payload, 4);
            if ($sampleCount < 1) {
                return;
            }

            self::ensureTrack($state, $trackId);
            if ($flags & 0x000100) {
                $offset = 8;
                if ($flags & 0x000001) {
                    $offset += 4;
                }
                if ($flags & 0x000004) {
                    $offset += 4;
                }
                $stride = 4;
                if ($flags & 0x000200) {
                    $stride += 4;
                }
                if ($flags & 0x000400) {
                    $stride += 4;
                }
                if ($flags & 0x000800) {
                    $stride += 4;
                }
                $units = 0;
                for ($i = 0; $i < $sampleCount; $i++) {
                    $units += self::u32($payload, $offset);
                    $offset += $stride;
                    if ($offset > strlen($payload)) {
                        break;
                    }
                }
                $state['tracks'][$trackId]['fragmentUnits'] += $units;
            } else {
                $state['tracks'][$trackId]['fragmentUnits'] += $sampleCount * (int) $state['fragmentDefaultDuration'];
            }

            return;
        }

        if ($type === 'stts') {
            $trackId = $state['currentTrackId'];
            if (! $trackId) {
                return;
            }

            self::ensureTrack($state, $trackId);
            $entries = self::u32($payload, 4);
            $offset = 8;
            $units = 0;
            for ($i = 0; $i < $entries; $i++) {
                $count = self::u32($payload, $offset);
                $delta = self::u32($payload, $offset + 4);
                $units += $count * $delta;
                $offset += 8;
                if ($offset > strlen($payload)) {
                    break;
                }
            }
            $state['tracks'][$trackId]['sttsUnits'] += $units;
        }
    }

    /**
     * Timescale and duration from an mvhd or mdhd payload.
     *
     * @return array{0: int, 1: int}
     */
    private static function mediaTiming(string $payload): array
    {
        $version = ord($payload[0] ?? "\0");

        if ($version === 1) {
            return [self::u32($payload, 20), self::u64($payload, 24)];
        }

        return [self::u32($payload, 12), self::u32($payload, 16)];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function ensureTrack(array &$state, int $trackId): void
    {
        if (! isset($state['tracks'][$trackId])) {
            $state['tracks'][$trackId] = [
                'timescale' => 0,
                'fragmentUnits' => 0,
                'sttsUnits' => 0,
                'headerUnits' => 0,
            ];
        }
    }

    private static function u32(string $data, int $offset): int
    {
        if ($offset < 0 || $offset + 4 > strlen($data)) {
            return 0;
        }

        $unpacked = unpack('N', substr($data, $offset, 4));

        return (int) ($unpacked[1] ?? 0);
    }

    private static function u64(string $data, int $offset): int
    {
        return (self::u32($data, $offset) * 4294967296) + self::u32($data, $offset + 4);
    }
}
