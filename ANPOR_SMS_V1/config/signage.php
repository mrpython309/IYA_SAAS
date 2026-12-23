<?php

return [

    /*
    | Wall-clock timezone for assignment times and the TV schedule.
    | Stop times such as 10:17 are compared in this zone, even if the
    | server process itself is left on UTC.
    */
    'timezone' => env('SIGNAGE_TIMEZONE', 'Asia/Kolkata'),

    'heartbeat_interval_seconds' => (int) env('SIGNAGE_HEARTBEAT_INTERVAL', 10),

    'poll_interval_seconds' => (int) env('SIGNAGE_POLL_INTERVAL', 3),

    'content_poll_cache_seconds' => (int) env('SIGNAGE_CONTENT_POLL_CACHE_SECONDS', 30),

    'offline_after_seconds' => (int) env('SIGNAGE_OFFLINE_AFTER', 15),

    'heartbeat_retention_days' => (int) env('SIGNAGE_HEARTBEAT_RETENTION_DAYS', 7),

    'default_image_duration' => (int) env('SIGNAGE_DEFAULT_IMAGE_DURATION', 10),

    'max_image_kb' => (int) env('SIGNAGE_MAX_IMAGE_KB', 10240),

    'max_video_kb' => (int) env('SIGNAGE_MAX_VIDEO_KB', 256000),

    /*
    | The disk name is resolved through Laravel's filesystem config.
    | Switch SIGNAGE_MEDIA_DISK to s3 when object storage is ready.
    */
    'media_disk' => env('SIGNAGE_MEDIA_DISK', 'public'),

    'admin_name' => env('ADMIN_NAME', 'Annapoorna Admin'),

    'admin_email' => env('ADMIN_EMAIL', 'admin@annapoorna.local'),

    'admin_password' => env('ADMIN_PASSWORD'),

    'image_mimes' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ],

    'video_mimes' => [
        'video/mp4' => 'mp4',
        'application/mp4' => 'mp4',
        'video/webm' => 'webm',
    ],

    'scope_priority' => [
        'screen' => 300,
        'location' => 200,
        'branch' => 100,
        'zone' => 50,
    ],

];
