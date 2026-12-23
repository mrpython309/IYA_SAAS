<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use App\Support\PlayerPresence;
use App\Support\SettingsStore;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Screen extends Model
{
    use HasActiveStatus;

    public const CODE_PATTERN = '[A-Za-z0-9_-]+(?: +[A-Za-z0-9_-]+)*';

    protected $fillable = [
        'screen_code',
        'screen_name',
        'branch_id',
        'location_id',
        'device_type',
        'orientation',
        'status',
        'pairing_code',
        'audio_enabled',
        'volume',
        'is_powered_on',
        'power_schedule_enabled',
        'power_on_time',
        'power_off_time',
        'last_seen_at',
    ];

    protected $hidden = [
        'api_token',
    ];

    protected function casts(): array
    {
        return [
            'paired_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'audio_enabled' => 'boolean',
            'volume' => 'integer',
            'is_powered_on' => 'boolean',
            'power_schedule_enabled' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function currentPlaylist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'current_playlist_id');
    }

    public function lastPlaylist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'last_playlist_id');
    }

    public function lastMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'last_media_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ScreenAssignment::class);
    }

    public function heartbeats(): HasMany
    {
        return $this->hasMany(ScreenHeartbeat::class);
    }

    protected function connectionStatus(): Attribute
    {
        return Attribute::get(function (): string {
            if ($this->last_seen_at === null) {
                return 'never_connected';
            }

            $seconds = (int) SettingsStore::get(
                'offline_after_seconds',
                config('signage.offline_after_seconds')
            );

            $now = now();
            if ($this->last_seen_at->gte($now->copy()->subSeconds($seconds))) {
                return 'online';
            }

            // The native marker only matters between the normal and native cutoffs.
            $nativeTimeout = PlayerPresence::DEVICE_OFFLINE_AFTER_SECONDS;
            if ($seconds < $nativeTimeout && $this->last_seen_at->gte($now->subSeconds($nativeTimeout))) {
                return PlayerPresence::hasDevice($this) ? 'online' : 'offline';
            }

            return 'offline';
        });
    }

    public function isOnline(): bool
    {
        return $this->connection_status === 'online';
    }

    public function isOffline(): bool
    {
        return $this->connection_status === 'offline';
    }

    public static function powerScheduleTimezone(): string
    {
        return (string) (config('signage.timezone') ?: config('app.timezone', 'Asia/Kolkata'));
    }

    protected function powerOnTime(): Attribute
    {
        return Attribute::get(fn (?string $value) => self::normalizedPowerTime($value, '06:00'));
    }

    protected function powerOffTime(): Attribute
    {
        return Attribute::get(fn (?string $value) => self::normalizedPowerTime($value, '23:00'));
    }

    private static function normalizedPowerTime(?string $value, string $fallback): string
    {
        if (preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?$/', trim($value ?? ''), $matches)) {
            return sprintf('%02d:%s', (int) $matches[1], $matches[2]);
        }

        return $fallback;
    }

    public function isOperatingNow(): bool
    {
        // If manual power is toggled off, screen is in standby
        if ($this->is_powered_on === false) {
            return false;
        }

        // If daily automated schedule is active, verify current time
        if ($this->power_schedule_enabled) {
            $currentTime = now(self::powerScheduleTimezone())->format('H:i');
            $onTime = $this->power_on_time ?: '06:00';
            $offTime = $this->power_off_time ?: '23:00';

            // Canonical HH:mm values compare consistently at minute boundaries.
            // Standard daytime range (e.g. 06:00 to 23:00)
            if ($onTime < $offTime) {
                return $currentTime >= $onTime && $currentTime < $offTime;
            }

            // Overnight operating range (e.g. 22:00 to 06:00)
            if ($onTime > $offTime) {
                return $currentTime >= $onTime || $currentTime < $offTime;
            }
        }

        return true;
    }

    public static function generatePairingCode(): string
    {
        do {
            $code = (string) random_int(1000, 9999);
        } while (static::query()->where('pairing_code', $code)->exists());

        return $code;
    }

    public static function generateScreenCode(Branch $branch, Location $location): string
    {
        $prefix = 'TV-'.Str::upper($branch->branch_code).'-'.Str::upper($location->location_code).'-';
        $sequence = static::query()->where('screen_code', 'like', $prefix.'%')->count() + 1;

        do {
            $code = $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while (static::query()->where('screen_code', $code)->exists());

        return $code;
    }

    public function issueToken(): string
    {
        // Pairing another player must not revoke players already using this screen.
        // Initialize the generation once, atomically, and retain legacy device tokens.
        static::query()->whereKey($this->getKey())->whereNull('api_token')->update([
            'api_token' => hash('sha256', Str::random(64)),
        ]);
        $this->refresh();
        $this->forceFill(['paired_at' => now()])->save();

        return $this->displayToken();
    }

    public function displayToken(): string
    {
        $generation = $this->screen_code.'|'.$this->pairing_code.'|'.($this->api_token ?? 'unpaired');

        return $this->screen_code.'.'.hash_hmac('sha256', $generation, (string) config('app.key'));
    }

    public static function findByToken(string $plain): ?self
    {
        $hashed = hash('sha256', $plain);
        $screen = static::query()->where('api_token', $hashed)->first();
        if ($screen) {
            return $screen;
        }

        if (str_contains($plain, '.')) {
            [$code, $sig] = explode('.', $plain, 2);
            $candidate = static::query()->where('screen_code', $code)->first();
            if ($candidate && hash_equals($candidate->displayToken(), $plain)) {
                return $candidate;
            }
        }

        return null;
    }
}
