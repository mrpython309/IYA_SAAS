<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CompactPlaybackHistory extends Command
{
    protected $signature = 'signage:compact-playback-history';

    protected $description = 'Fold raw screen heartbeats into daily playback history and remove the raw rows';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->error('Compaction runs on MySQL.');

            return self::FAILURE;
        }

        $rawCount = (int) DB::table('screen_heartbeats')->count();
        if ($rawCount === 0) {
            $this->info('No raw heartbeat rows to compact.');

            return self::SUCCESS;
        }

        if (DB::table('screen_playback_daily')->exists()) {
            $this->error('Daily playback history already has rows. Refusing to mix them with a new rollup.');

            return self::FAILURE;
        }

        $this->info('Rolling '.$rawCount.' heartbeat rows into daily history...');
        DB::disableQueryLog();
        DB::statement('
            INSERT INTO screen_playback_daily
                (stat_date, screen_id, playlist_id, media_id, status, hit_count, hours, created_at, updated_at)
            SELECT d, screen_id, playlist_id, media_id, status, SUM(hits), JSON_OBJECTAGG(hour_of_day, hits), NOW(), NOW()
            FROM (
                SELECT
                    DATE(reported_at) AS d,
                    HOUR(reported_at) AS hour_of_day,
                    screen_id,
                    IFNULL(playlist_id, 0) AS playlist_id,
                    IFNULL(media_id, 0) AS media_id,
                    IF(status IS NULL OR status = \'\', \'playing\', status) AS status,
                    COUNT(*) AS hits
                FROM screen_heartbeats
                GROUP BY DATE(reported_at), HOUR(reported_at), screen_id, IFNULL(playlist_id, 0), IFNULL(media_id, 0), IF(status IS NULL OR status = \'\', \'playing\', status)
            ) AS hourly
            GROUP BY d, screen_id, playlist_id, media_id, status
        ');

        $rolled = (int) DB::table('screen_playback_daily')->sum('hit_count');
        $rawPlaying = (int) DB::table('screen_heartbeats')->where('status', 'playing')->whereNotNull('media_id')->count();
        $dailyPlaying = (int) DB::table('screen_playback_daily')->where('status', 'playing')->where('media_id', '>', 0)->sum('hit_count');

        if ($rolled !== $rawCount || $dailyPlaying !== $rawPlaying) {
            DB::table('screen_playback_daily')->delete();
            $this->error('Rollup did not match the raw heartbeats, so the daily rows were removed. Raw heartbeats were left in place.');

            return self::FAILURE;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::table('screen_heartbeats')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $dailyRows = (int) DB::table('screen_playback_daily')->count();
        $this->info('Kept '.$rolled.' check-ins in '.$dailyRows.' daily rows and cleared the raw heartbeat table.');

        return self::SUCCESS;
    }
}
