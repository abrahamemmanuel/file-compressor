<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

     'client' => [
        'secret_key' => env('COMPRESSION_KEY'),
        'origin_url' => env('COMPRESSION_ORIGIN_URL'),
        'webhook_url' => env('COMPRESSION_WEBHOOK'),
        'default_folder' => env('COMPRESSION_FOLDER_PATH', 'chunks'),
        'compile_folder' => env('COMPRESSION_COMPILE_PATH', 'compiled'),
    ],

    'compression' => [
        'image' => [
            'high_res' => env('IMAGE_HIGH_RES'),
            'medium_res' => env('IMAGE_MEDIUM_RES'),
            'low_res' => env('IMAGE_LOW_RES'),
        ],
        'video' => [
            'high_bit' => env('VIDEO_HIGH_BIT'),
            'medium_bit' => env('VIDEO_MEDIUM_BIT'),
            'low_bit' => env('VIDEO_LOW_BIT'),
            'width' => env('VIDEO_WIDTH'),
        ],
        'audio' => [
            'high_bit' => env('AUDIO_HIGH_BIT'),
            'medium_bit' => env('AUDIO_MEDIUM_BIT'),
            'low_bit' => env('AUDIO_LOW_BIT'),
        ],
    ],

    'ffmpeg' => [
        'binary' => env('FFMPEG_BINARY_PATH'),
        'probe' => env('FFPROBE_BINARY_PATH'),
        'timeout' => env('FFMPEG_DEFAULT_TIMEOUT'),
        'threads' => env('FFMPEG_THREAD_NUMBER'),
    ]

];
