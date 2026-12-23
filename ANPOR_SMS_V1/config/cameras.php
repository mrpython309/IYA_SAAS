<?php

return [

    /*
    | Full path to ffmpeg.exe when it is not already on PATH.
    | The camera module uses it to draw an RTSP picture in the browser.
    */
    'ffmpeg_path' => env('CAMERA_FFMPEG_PATH'),

    'probe_timeout_seconds' => (int) env('CAMERA_PROBE_TIMEOUT', 5),

];
