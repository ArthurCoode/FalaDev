<?php

namespace App\Speech;

/**
 * File name for an uploaded recording. Some providers detect the format by
 * the extension, and PHP's temporary uploads have none.
 */
final class AudioFile
{
    public static function name(string $mimeType): string
    {
        $extension = match (strtolower(explode(';', $mimeType)[0])) {
            'audio/webm', 'video/webm' => 'webm',
            'audio/ogg' => 'ogg',
            'audio/mp4', 'video/mp4' => 'mp4',
            'audio/mpeg' => 'mp3',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/x-m4a', 'audio/m4a' => 'm4a',
            'audio/flac' => 'flac',
            default => 'webm',
        };

        return "answer.{$extension}";
    }
}
