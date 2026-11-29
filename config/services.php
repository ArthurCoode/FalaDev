<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    // Speech-to-text candidates (php artisan faladev:compare-stt).
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
    ],

    'deepgram' => [
        'key' => env('DEEPGRAM_API_KEY'),
        'model' => env('DEEPGRAM_MODEL', 'nova-3'),
    ],

    'elevenlabs' => [
        'key' => env('ELEVENLABS_API_KEY'),
        'stt_model_id' => env('ELEVENLABS_STT_MODEL_ID', 'scribe_v2'),
        'base_url' => env('ELEVENLABS_BASE_URL', 'https://api.elevenlabs.io'),
        // "Matilda": American English, professional tone.
        'voice_id' => env('ELEVENLABS_VOICE_ID', 'XrExE9yKIg1WjnnlVkGX'),
        'model_id' => env('ELEVENLABS_MODEL_ID', 'eleven_v4_turbo'),
        'output_format' => env('ELEVENLABS_OUTPUT_FORMAT', 'mp3_44100_64'),
        'timeout' => (int) env('ELEVENLABS_TIMEOUT', 15),
    ],

];
