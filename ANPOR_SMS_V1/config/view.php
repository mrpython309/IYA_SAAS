<?php

$storageViews = storage_path('framework/views');

// Ensure directory exists if possible
if (! is_dir($storageViews)) {
    @mkdir($storageViews, 0777, true);
}

// Check if directory is actually writable by the web server
$isStorageWritable = false;
if (is_dir($storageViews)) {
    $probe = $storageViews.'/.probe_'.uniqid();
    if (@file_put_contents($probe, '1') !== false) {
        $isStorageWritable = true;
        @unlink($probe);
    }
}

// Fall back directly to system temporary directory (guaranteed writable on Linux without tempnam warnings)
$compiledPath = $isStorageWritable ? $storageViews : sys_get_temp_dir();

return [

    /*
    |--------------------------------------------------------------------------
    | View Storage Paths
    |--------------------------------------------------------------------------
    |
    | Most templating systems load templates from disk. Here you may specify
    | an array of paths that should be checked for your views. Of course
    | the usual Laravel view path has already been registered for you.
    |
    */

    'paths' => [
        resource_path('views'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Compiled View Path
    |--------------------------------------------------------------------------
    |
    | This option determines where all the compiled Blade templates will be
    | stored for your application. Typically, this is within the storage
    | directory. However, as usual, you are free to change this value.
    |
    */

    'compiled' => env('VIEW_COMPILED_PATH', $compiledPath),

];


