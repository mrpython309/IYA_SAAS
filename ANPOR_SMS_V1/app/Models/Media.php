<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class Media extends Model
{
    use HasActiveStatus;

    protected $table = 'media';

    protected $fillable = [
        'uuid',
        'name',
        'type',
        'mime_type',
        'disk',
        'file_path',
        'file_size',
        'duration_seconds',
        'width',
        'height',
        'start_date',
        'expiry_date',
        'tags',
        'category',
        'description',
        'trim_start',
        'trim_end',
        'studio_data',
        'status',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expiry_date' => 'date',
            'studio_data' => 'array',
            'trim_start' => 'float',
            'trim_end' => 'float',
        ];
    }

    public function isTrimmed(): bool
    {
        return $this->trim_start !== null && $this->trim_end !== null && $this->trim_end > $this->trim_start;
    }

    public function effectiveDuration(): ?float
    {
        if ($this->isTrimmed()) {
            return round($this->trim_end - $this->trim_start, 2);
        }

        return $this->duration_seconds ? (float) $this->duration_seconds : null;
    }

    public function formattedDuration(): string
    {
        $duration = $this->effectiveDuration();
        if ($duration === null) {
            return '—';
        }

        $totalSec = (int) round($duration);
        $min = floor($totalSec / 60);
        $sec = $totalSec % 60;

        return sprintf('%02d:%02d', $min, $sec);
    }

    /**
     * Studio composition the TV and library preview must reproduce.
     *
     * @return array<string, mixed>
     */
    public function studioPayload(): array
    {
        $studio = is_array($this->studio_data) ? $this->studio_data : [];
        $layers = [];
        foreach ($studio['layers'] ?? [] as $layer) {
            if (is_array($layer)) {
                $layers[] = $layer;
            }
        }

        $imageAdjust = is_array($studio['imageAdjust'] ?? null) ? $studio['imageAdjust'] : null;
        if (is_array($imageAdjust)) {
            // The cropped bitmap is already stored on the image file. Keeping the
            // data URL here would put tens of megabytes into every TV content poll.
            unset($imageAdjust['croppedData']);
        }

        return [
            'aspectRatio' => $studio['aspectRatio'] ?? null,
            'fitMode' => $studio['fitMode'] ?? null,
            'crop' => is_array($studio['crop'] ?? null) ? $studio['crop'] : null,
            'imageAdjust' => $imageAdjust,
            'videoAdjust' => is_array($studio['videoAdjust'] ?? null) ? $studio['videoAdjust'] : null,
            'videoAnimation' => $studio['videoAnimation'] ?? null,
            'animationDuration' => $studio['animationDuration'] ?? null,
            'layers' => $layers,
            'trimStart' => $this->trim_start,
            'trimEnd' => $this->trim_end,
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function playlistItems(): HasMany
    {
        return $this->hasMany(PlaylistItem::class);
    }

    public function isImage(): bool
    {
        return $this->type === 'image';
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function playbackUrl(): string
    {
        $version = $this->updated_at?->timestamp;
        $static = $this->publicStorageUrl($this->file_path, $version);
        if ($static !== null) {
            return $static;
        }

        return URL::route('tv.media', ['medium' => $this->uuid, 'v' => $version], false);
    }

    /**
     * Small image used in lists. Falls back to the full file when a thumb cannot be made.
     */
    public function previewUrl(): string
    {
        if ($this->isImage()) {
            $thumb = $this->imageThumbUrl(false);
            if ($thumb !== null) {
                return $thumb;
            }
        }

        return $this->playbackUrl();
    }

    /**
     * Build a 320px JPEG thumb for library grids. Call on upload/replace, not on every list render.
     */
    public function ensureImageThumb(): void
    {
        $this->imageThumbUrl(true);
    }

    /**
     * JPEG already saved for this video, or null when it still has to be made.
     */
    public function videoPosterUrl(): ?string
    {
        if (! $this->isVideo() || ! $this->file_path) {
            return null;
        }

        $relative = $this->thumbRelativePath();
        if (! Storage::disk('public')->exists($relative)) {
            return null;
        }

        return $this->publicStorageUrl($relative, null);
    }

    /**
     * Create the JPEG poster if it is missing. Returns the storage path, or null when it cannot be made.
     */
    public function ensureVideoPoster(): ?string
    {
        if (! $this->isVideo() || ! $this->file_path) {
            return null;
        }

        $relative = $this->thumbRelativePath();
        $disk = Storage::disk('public');
        if (! $disk->exists($relative) && ! $this->writeVideoThumb($relative)) {
            return null;
        }

        return $relative;
    }

    private function thumbRelativePath(): string
    {
        return 'media/thumbs/'.$this->id.'-'.($this->updated_at?->timestamp ?? '0').'.jpg';
    }

    private function imageThumbUrl(bool $generate = false): ?string
    {
        if (! $this->isImage() || ! $this->file_path) {
            return null;
        }

        $relative = $this->thumbRelativePath();
        $disk = Storage::disk('public');

        if (! $disk->exists($relative)) {
            if (! $generate || ! function_exists('imagecreatefromstring')) {
                return null;
            }

            $sourceDisk = Storage::disk($this->disk ?: 'public');
            $source = $sourceDisk->path($this->file_path);
            if (! is_file($source)) {
                return null;
            }

            $raw = @file_get_contents($source);
            $image = $raw !== false ? @imagecreatefromstring($raw) : false;
            if ($image === false) {
                return null;
            }

            $width = imagesx($image);
            $height = imagesy($image);
            $max = 320;
            $scale = min($max / max($width, 1), $max / max($height, 1), 1);
            $targetWidth = max(1, (int) round($width * $scale));
            $targetHeight = max(1, (int) round($height * $scale));
            $scaled = imagescale($image, $targetWidth, $targetHeight);
            imagedestroy($image);
            if ($scaled === false) {
                return null;
            }

            ob_start();
            imagejpeg($scaled, null, 72);
            $jpeg = ob_get_clean();
            imagedestroy($scaled);
            if (! is_string($jpeg) || $jpeg === '') {
                return null;
            }

            $disk->put($relative, $jpeg);
        }

        return $this->publicStorageUrl($relative, null);
    }

    private function writeVideoThumb(string $relative): bool
    {
        $sourceDisk = Storage::disk($this->disk ?: 'public');
        $source = $sourceDisk->path($this->file_path);
        if (! is_file($source)) {
            return false;
        }

        $ffmpeg = $this->ffmpegBinary();
        if ($ffmpeg === null) {
            return false;
        }

        $lockPath = storage_path('framework/cache/video-thumb-'.$this->id.'.lock');
        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            return false;
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                return false;
            }

            $disk = Storage::disk('public');
            if ($disk->exists($relative)) {
                return true;
            }

            $temp = tempnam(sys_get_temp_dir(), 'vthumb');
            if ($temp === false) {
                return false;
            }

            $jpegPath = $temp.'.jpg';
            @unlink($temp);
            $saved = $this->grabVideoFrame($ffmpeg, $source, $jpegPath, '0.5')
                || $this->grabVideoFrame($ffmpeg, $source, $jpegPath, '0');
            if (! $saved || ! is_file($jpegPath)) {
                @unlink($jpegPath);

                return false;
            }

            $bytes = file_get_contents($jpegPath);
            @unlink($jpegPath);
            if (! is_string($bytes) || $bytes === '') {
                return false;
            }

            $disk->put($relative, $bytes);

            return true;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function grabVideoFrame(string $ffmpeg, string $source, string $jpegPath, string $offset): bool
    {
        $process = new Process([
            $ffmpeg,
            '-y',
            '-ss',
            $offset,
            '-i',
            $source,
            '-frames:v',
            '1',
            '-vf',
            'scale=320:-2',
            '-q:v',
            '6',
            $jpegPath,
        ]);
        $process->setTimeout(25);

        try {
            $process->run();
        } catch (\Throwable) {
            return false;
        }

        return $process->isSuccessful() && is_file($jpegPath) && filesize($jpegPath) > 100;
    }

    private function ffmpegBinary(): ?string
    {
        $configured = config('cameras.ffmpeg_path');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $extra = [
            'C:\\laragon\\bin\\ffmpeg\\bin',
            'C:\\ffmpeg\\bin',
        ];
        foreach (glob('C:\\ffmpeg\\*\\bin') ?: [] as $directory) {
            $extra[] = $directory;
        }

        $found = (new ExecutableFinder())->find('ffmpeg', null, $extra);

        return (is_string($found) && $found !== '') ? $found : null;
    }

    private function publicStorageUrl(?string $path, ?int $version): ?string
    {
        if (($this->disk ?: 'public') !== 'public' || ! $path) {
            return null;
        }

        $relative = 'storage/'.ltrim(str_replace('\\', '/', $path), '/');

        return '/'.$relative.($version ? '?v='.$version : '');
    }

    public function formattedSize(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
