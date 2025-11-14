<?php

return [

    'host' => env('MEDIAMTX_HOST', 'http://localhost:9997'),
    'stream_path' => env('STREAM_PATH', 'padel_live'),

    'linux' => [
        'work_dir' => env('WORK_DIR'),
        'script' => env('TRANSCODE_SCRIPT'),
        'ffmpeg' => env('FFMPEG_PATH'),
        'bash' => env('BASH_PATH'),
        'highlight' => env('HIGHLIGHT_DIR'),
    ],

    'windows' => [
        'work_dir' => env('WORK_DIR_WIN'),
        'script' => env('TRANSCODE_SCRIPT_WIN'),
        'ffmpeg' => env('FFMPEG_PATH_WIN'),
        'bash' => env('BASH_PATH_WIN'),
        'highlight' => env('HIGHLIGHT_DIR_WIN'),
    ],

];
