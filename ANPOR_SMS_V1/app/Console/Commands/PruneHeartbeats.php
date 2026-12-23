<?php

namespace App\Console\Commands;

use App\Models\ScreenHeartbeat;
use Illuminate\Console\Command;

class PruneHeartbeats extends Command
{
    protected $signature = 'signage:prune-heartbeats';

    protected $description = 'Delete leftover raw heartbeat rows older than the configured retention period';

    public function handle(): int
    {
        $days = max(1, (int) config('signage.heartbeat_retention_days'));
        $deleted = ScreenHeartbeat::query()
            ->where('reported_at', '<', now()->subDays($days))
            ->delete();

        $this->info('Removed '.$deleted.' heartbeat records older than '.$days.' days.');

        return self::SUCCESS;
    }
}
