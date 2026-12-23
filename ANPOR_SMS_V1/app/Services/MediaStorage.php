<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use App\Support\MediaProbe;
use App\Support\SettingsStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaStorage
{
    public function store(UploadedFile $file, string $name, User $user): Media
    {
        $detected = $this->inspect($file);

        $disk = (string) config('signage.media_disk', 'public');
        $path = 'media/'.Str::uuid()->toString().'.'.$detected['extension'];

        $stored = Storage::disk($disk)->put($path, fopen($file->getPathname(), 'r'));
        if ($stored === false) {
            throw ValidationException::withMessages([
                'file' => 'The file could not be stored. Try the upload again.',
            ]);
        }

        $medium = Media::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'type' => $detected['type'],
            'mime_type' => $detected['mime'],
            'disk' => $disk,
            'file_path' => $path,
            'file_size' => $file->getSize() ?: 0,
            'duration_seconds' => $detected['duration'],
            'width' => $detected['width'],
            'height' => $detected['height'],
            'status' => Media::ACTIVE,
            'uploaded_by' => $user->id,
        ]);

        $medium->ensureImageThumb();
        $medium->ensureVideoPoster();

        return $medium;
    }

    public function replace(Media $media, UploadedFile $file): void
    {
        $detected = $this->inspect($file);
        $disk = (string) config('signage.media_disk', 'public');
        $path = 'media/'.Str::uuid()->toString().'.'.$detected['extension'];
        $previousDisk = $media->disk;
        $previousPath = $media->file_path;

        $stored = Storage::disk($disk)->put($path, fopen($file->getPathname(), 'r'));
        if ($stored === false) {
            throw ValidationException::withMessages([
                'file' => 'The replacement file could not be stored.',
            ]);
        }

        $media->fill([
            'type' => $detected['type'],
            'mime_type' => $detected['mime'],
            'disk' => $disk,
            'file_path' => $path,
            'file_size' => $file->getSize() ?: 0,
            'duration_seconds' => $detected['duration'],
            'width' => $detected['width'],
            'height' => $detected['height'],
        ])->save();

        Storage::disk($previousDisk)->delete($previousPath);
        $this->deleteThumbsFor($media);
        $media->ensureImageThumb();
        $media->ensureVideoPoster();
    }

    public function deleteFile(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->file_path);
        $this->deleteThumbsFor($media);
    }

    private function deleteThumbsFor(Media $media): void
    {
        $disk = Storage::disk('public');
        $prefix = $media->id.'-';
        foreach ($disk->files('media/thumbs') as $file) {
            if (str_starts_with(basename($file), $prefix)) {
                $disk->delete($file);
            }
        }
    }

    /**
     * @return array{mime: string, extension: string, type: string, width: ?int, height: ?int, duration: ?int}
     */
    public function inspect(UploadedFile $file): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname()) ?: '';
        $images = config('signage.image_mimes');
        $videos = config('signage.video_mimes');

        if (isset($images[$mime])) {
            $maxKb = SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb'));
            $max = $maxKb * 1024;
            if (($file->getSize() ?: 0) > $max) {
                $formattedMax = $maxKb >= 1024 ? round($maxKb / 1024, 1) . ' MB' : $maxKb . ' KB';
                throw ValidationException::withMessages([
                    'file' => "This image is larger than the allowed size. Maximum allowed size is {$formattedMax}.",
                ]);
            }

            [$width, $height] = MediaProbe::imageSize($file->getPathname());
            if ($width === null) {
                throw ValidationException::withMessages([
                    'file' => 'The image file could not be read. Upload a valid JPG, PNG, or WEBP file.',
                ]);
            }

            return [
                'mime' => $mime,
                'extension' => $images[$mime],
                'type' => 'image',
                'width' => $width,
                'height' => $height,
                'duration' => null,
            ];
        }

        if (isset($videos[$mime])) {
            $maxKb = SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb'));
            $max = $maxKb * 1024;
            if (($file->getSize() ?: 0) > $max) {
                $formattedMax = $maxKb >= 1024 ? round($maxKb / 1024, 1) . ' MB' : $maxKb . ' KB';
                throw ValidationException::withMessages([
                    'file' => "This video is larger than the allowed size. Maximum allowed size is {$formattedMax}.",
                ]);
            }

            return [
                'mime' => $mime,
                'extension' => $videos[$mime],
                'type' => 'video',
                'width' => null,
                'height' => null,
                'duration' => MediaProbe::duration($file->getPathname(), $videos[$mime]),
            ];
        }

        throw ValidationException::withMessages([
            'file' => 'Only JPG, JPEG, PNG, WEBP, MP4, and WEBM files are allowed.',
        ]);
    }
}
