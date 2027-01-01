<?php

declare(strict_types=1);

namespace Modules\Splash\Services;

use Modules\Splash\Contracts\MediaPageDetector;
use Modules\Splash\Data\MediaEmbedData;

final class DefaultMediaPageDetector implements MediaPageDetector
{
    public function detect(string $url): ?MediaEmbedData
    {
        $trimmed = trim($url);

        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/)([A-Za-z0-9_-]{11})#', $trimmed, $m) === 1) {
            return new MediaEmbedData('YouTube', 'https://www.youtube-nocookie.com/embed/'.$m[1], $trimmed);
        }

        if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $trimmed, $m) === 1) {
            return new MediaEmbedData('Vimeo', 'https://player.vimeo.com/video/'.$m[1], $trimmed);
        }

        if (preg_match('#(?:dailymotion\.com/video/|dai\.ly/)([A-Za-z0-9]+)#', $trimmed, $m) === 1) {
            return new MediaEmbedData('Dailymotion', 'https://www.dailymotion.com/embed/video/'.$m[1], $trimmed);
        }

        if (preg_match('#tiktok\.com/@[^/]+/video/(\d+)#', $trimmed, $m) === 1) {
            return new MediaEmbedData('TikTok', 'https://www.tiktok.com/embed/v2/'.$m[1], $trimmed);
        }

        if (preg_match('#open\.spotify\.com/(track|album|playlist|episode)/([A-Za-z0-9]+)#', $trimmed, $m) === 1) {
            return new MediaEmbedData('Spotify', "https://open.spotify.com/embed/{$m[1]}/{$m[2]}", $trimmed);
        }

        if (preg_match('~^https?://(?:www\.)?soundcloud\.com/[^/]+/[^/?#]+~i', $trimmed) === 1) {
            return new MediaEmbedData('SoundCloud', 'https://w.soundcloud.com/player/?url='.urlencode($trimmed), $trimmed);
        }

        return null;
    }
}
