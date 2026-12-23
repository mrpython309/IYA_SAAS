<?php

namespace App\Console\Commands;

use App\Services\ReportArchive;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ArchiveClosedPlaybackDays extends Command
{
    protected $signature = 'signage:archive-closed-days';

    protected $description = 'Store each finished day on its report row, then delete that day from the daily playback table';

    public function handle(ReportArchive $archive): int
    {
        $deleted = $archive->closeCompletedDays();
        $remaining = (int) DB::table('screen_playback_daily')->count();
        $this->info('Stored finished days in reports and removed '.$deleted.' daily playback rows. '.$remaining.' rows remain for today.');

        return self::SUCCESS;
    }
}
