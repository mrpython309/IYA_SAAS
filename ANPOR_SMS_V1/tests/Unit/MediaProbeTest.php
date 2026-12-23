<?php

namespace Tests\Unit;

use App\Support\MediaProbe;
use PHPUnit\Framework\TestCase;

class MediaProbeTest extends TestCase
{
    public function test_regular_mp4_uses_movie_header_duration(): void
    {
        $path = $this->mp4([
            $this->box('ftyp', 'isom'.pack('N', 0)),
            $this->box('moov', $this->mvhd(1000, 15000)),
        ]);

        $this->assertSame(15, MediaProbe::duration($path, 'mp4'));
    }

    public function test_version_1_movie_header_duration(): void
    {
        $payload = pack('N', 0x01000000)
            .pack('N', 0).pack('N', 0)
            .pack('N', 0).pack('N', 0)
            .pack('N', 1000)
            .pack('N', 0).pack('N', 10000);

        $path = $this->mp4([
            $this->box('moov', $this->box('mvhd', $payload)),
        ]);

        $this->assertSame(10, MediaProbe::duration($path, 'mp4'));
    }

    public function test_fragmented_mp4_sums_default_sample_durations(): void
    {
        $mvhd = $this->mvhd(1000, 0);
        $trak = $this->box('trak', $this->tkhd(1).$this->box('mdia', $this->mdhd(24000, 0)));
        $trex = $this->box('trex', pack('NNNNNN', 0, 1, 1, 0, 0, 0));
        $moov = $this->box('moov', $mvhd.$trak.$this->box('mvex', $trex));

        $tfhd = $this->box('tfhd', pack('NNN', 0x000008, 1, 1001));
        $trun = $this->box('trun', pack('NN', 0, 240));
        $moof = $this->box('moof', $this->box('traf', $tfhd.$trun));

        $path = $this->mp4([$moov, $moof]);

        $this->assertSame(10, MediaProbe::duration($path, 'mp4'));
    }

    public function test_fragmented_mp4_sums_per_sample_durations(): void
    {
        $trak = $this->box('trak', $this->tkhd(1).$this->box('mdia', $this->mdhd(1000, 0)));
        $moov = $this->box('moov', $this->mvhd(1000, 0).$trak);
        $tfhd = $this->box('tfhd', pack('NN', 0, 1));
        $trun = $this->box('trun', pack('NN', 0x000100, 2).pack('NN', 4000, 6000));
        $path = $this->mp4([$moov, $this->box('moof', $this->box('traf', $tfhd.$trun))]);

        $this->assertSame(10, MediaProbe::duration($path, 'mp4'));
    }

    public function test_zero_movie_header_is_not_reported_as_one_second(): void
    {
        $path = $this->mp4([
            $this->box('moov', $this->mvhd(1000, 0)),
        ]);

        $this->assertNull(MediaProbe::duration($path, 'mp4'));
    }

    public function test_mvhd_bytes_inside_media_data_are_ignored(): void
    {
        $fake = str_repeat("\0", 8).'mvhd'.pack('C', 0).str_repeat("\0", 15).pack('N', 1000).pack('N', 1000);
        $path = $this->mp4([
            $this->box('mdat', $fake),
            $this->box('moov', $this->mvhd(1000, 15000)),
        ]);

        $this->assertSame(15, MediaProbe::duration($path, 'mp4'));
    }

    public function test_sample_table_is_used_when_movie_header_duration_is_zero(): void
    {
        $stts = $this->box('stts', pack('NNN', 0, 1, 25).pack('N', 1000));
        $trak = $this->box('trak', $this->tkhd(1).$this->box('mdia', $this->mdhd(1000, 0).$this->box('minf', $this->box('stbl', $stts))));
        $path = $this->mp4([
            $this->box('moov', $this->mvhd(1000, 0).$trak),
        ]);

        $this->assertSame(25, MediaProbe::duration($path, 'mp4'));
    }

    private function mp4(array $boxes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mp4');
        file_put_contents($path, implode('', $boxes));
        $this->files[] = $path;

        return $path;
    }

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function box(string $type, string $payload): string
    {
        return pack('N', 8 + strlen($payload)).$type.$payload;
    }

    private function mvhd(int $timescale, int $duration): string
    {
        return $this->box('mvhd', pack('NNNNN', 0, 0, 0, $timescale, $duration));
    }

    private function mdhd(int $timescale, int $duration): string
    {
        return $this->box('mdhd', pack('NNNNN', 0, 0, 0, $timescale, $duration));
    }

    private function tkhd(int $trackId): string
    {
        return $this->box('tkhd', pack('NNNN', 0, 0, 0, $trackId));
    }
}
