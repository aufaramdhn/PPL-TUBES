<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Layanan integrasi YouTube Data API v3 dengan timeout, fallback aman, dan caching.
 */
class YoutubeService
{
    private string $apiKey;

    /** @var array<string, mixed> */
    private array $channels;

    private int $timeout;

    private int $cacheMinutes;

    public function __construct()
    {
        $this->apiKey = (string) (config('services.youtube.api_key') ?? '');
        $channels = config('services.youtube.channels', []);
        $this->channels = is_array($channels) ? $channels : [];
        $this->timeout = 10; // 10 seconds timeout
        $this->cacheMinutes = 60; // 60 minutes cache
    }

    /**
     * Fetch video details by video ID.
     *
     * @return array<string, mixed>|null
     */
    public function getVideoDetails(string $videoId): ?array
    {
        if ($this->apiKey === '') {
            Log::warning('YouTube API key not configured');

            return null;
        }

        $cacheKey = 'video_'.$videoId;

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($videoId): ?array {
            try {
                $response = Http::timeout($this->timeout)
                    ->get('https://www.googleapis.com/youtube/v3/videos', [
                        'part' => 'snippet,statistics',
                        'id' => $videoId,
                        'key' => $this->apiKey,
                    ]);

                if ($response->failed()) {
                    Log::error('YouTube API failed to fetch video details', [
                        'video_id' => $videoId,
                        'status' => $response->status(),
                    ]);

                    return null;
                }

                $data = $response->json();

                return $data['items'][0] ?? null;
            } catch (Exception $e) {
                Log::error('YouTube API exception while fetching video details', [
                    'video_id' => $videoId,
                    'error' => $e->getMessage(),
                ]);

                return null;
            }
        });
    }

    /**
     * Fetch mixed feed from multiple channels.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMixedChannelFeed(int $totalVideos = 20, int $videosPerChannel = 10): array
    {
        if ($this->apiKey === '') {
            Log::warning('YouTube API key not configured');

            return [];
        }

        $channelIds = array_values(array_filter(
            $this->channels,
            static fn (mixed $id): bool => is_string($id) && $id !== ''
        ));

        if ($channelIds === []) {
            Log::warning('No YouTube channels configured');

            return [];
        }

        $cacheKey = 'youtube_feed_mixed_'.md5(implode(',', $channelIds).$totalVideos);
        $videos = Cache::get($cacheKey);

        if (is_array($videos)) {
            return $videos;
        }

        $allVideos = collect();

        foreach ($channelIds as $channelId) {
            $allVideos = $allVideos->merge($this->fetchChannelVideos($channelId, $videosPerChannel));
        }

        $sortedVideos = $allVideos
            ->sortByDesc(static fn (array $video): string => (string) ($video['snippet']['publishedAt'] ?? ''))
            ->values()
            ->take($totalVideos)
            ->all();

        // Only cache if we got successful results
        if ($sortedVideos !== []) {
            Cache::put($cacheKey, $sortedVideos, $this->cacheMinutes * 60);
        }

        return $sortedVideos;
    }

    /**
     * Clear all YouTube-related cache.
     */
    public function clearCache(): void
    {
        Cache::forget('youtube_feed_mixed_home');
        Cache::forget('youtube_feed_mixed_detail');

        Log::info('YouTube cache cleared');
    }

    /**
     * Ambil daftar video terbaru dari satu channel YouTube dengan penanganan error aman.
     *
     * @return array<int, array<string, mixed>>
     */
    private function fetchChannelVideos(string $channelId, int $videosPerChannel): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->get('https://www.googleapis.com/youtube/v3/search', [
                    'part' => 'snippet',
                    'channelId' => $channelId,
                    'maxResults' => $videosPerChannel,
                    'order' => 'date',
                    'type' => 'video',
                    'key' => $this->apiKey,
                ]);

            if ($response->successful()) {
                $items = $response->json('items');

                return is_array($items) ? $items : [];
            }

            Log::warning('YouTube API failed to fetch channel feed', [
                'channel_id' => $channelId,
                'status' => $response->status(),
            ]);
        } catch (Exception $e) {
            Log::error('YouTube API exception while fetching channel feed', [
                'channel_id' => $channelId,
                'error' => $e->getMessage(),
            ]);
        }

        return [];
    }
}
