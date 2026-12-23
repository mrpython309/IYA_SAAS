<?php
namespace App\Support;

use App\Models\Screen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PlayerPresence
{
    public const DEVICE_OFFLINE_AFTER_SECONDS = 30;

    private static function key(Screen $screen): string
    {
        return 'native-player:'.$screen->id.':'.hash('sha256', $screen->displayToken());
    }

    public static function hasDevice(Screen $screen): bool
    {
        return (bool) Cache::get(self::key($screen), false);
    }

    public static function mayReport(Request $request, Screen $screen): bool
    {
        $source = $request->header('X-Player-Source', 'web');
        if ($source === 'preview') return false;
        if ($source === 'device') {
            if (! self::hasDevice($screen)) {
                Cache::forever(self::key($screen), true);
            }
        }
        return true;
    }

    public static function updatesLastSeen(Request $request, Screen $screen): bool
    {
        $source = $request->header('X-Player-Source', 'web');

        return $source === 'device' || ($source !== 'preview' && ! self::hasDevice($screen));
    }
}
