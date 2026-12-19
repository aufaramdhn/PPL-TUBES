<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class YoutubeService
{
    private string $apiKey;
    private array $channels;
    private int $timeout;
    private int $cacheMinutes;

    public function __construct()
    {
        $this->apiKey = config('services.youtube.api_key', '');
        $this->channels = config('services.youtube.channels', []);
        $this->timeout = 10; // 10 seconds timeout
        $this->cacheMinutes = 60; // 60 minutes cache
    }

    /**
     * Fetch video details by video ID
     *
     * @param string $videoId
     * @return array|null
     */
    public function getVideoDetails(string $videoId): ?array
    {
        if (empty($this->apiKey)) {
            Log::warning('YouTube API key not configured');
            return null;
        }

        $cacheKey = 'video_' . $videoId;

        return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($videoId) {
            try {
                $response = Http::timeout($this->timeout)
                    ->get('https://www.googleapis.com/youtube/v3/videos', [
                        'part' => 'snippet,statistics',
                        'id' => $videoId,
                        'key' => $this->apiKey
                    ]);

                if ($response->failed()) {
                    Log::error('YouTube API failed to fetch video details', [
                        'video_id' => $videoId,
                        'status' => $response->status()
                    ]);
                    return null;
                }

                $data = $response->json();
                return $data['items'][0] ?? null;

            } catch (\Exception $e) {
                Log::error('YouTube API exception while fetching video details', [
                    'video_id' => $videoId,
                    'error' => $e->getMessage()
                ]);
                return null;
            }
        });
    }

    /**
     * Fetch mixed feed from multiple channels
     *
     * @param int $totalVideos
     * @param int $videosPerChannel
     * @return array
     */
    public function getMixedChannelFeed(int $totalVideos = 20, int $videosPerChannel = 10): array
    {
        if (empty($this->apiKey)) {
            Log::warning('YouTube API key not configured');
            return [];
        }

        $channelIds = array_filter(array_values($this->channels));

        if (empty($channelIds)) {
            Log::warning('No YouTube channels configured');
            return [];
        }

        $cacheKey = 'youtube_feed_mixed_' . md5(implode(',', $channelIds) . $totalVideos);

        $videos = Cache::get($cacheKey);

        // Return cached data if exists
        if ($videos !== null) {
            return $videos;
        }

        // Fetch fresh data
        $allVideos = collect();

        foreach ($channelIds as $channelId) {
            if (empty($channelId)) {
                continue;
            }

            try {
                $response = Http::timeout($this->timeout)
                    ->get('https://www.googleapis.com/youtube/v3/search', [
                        'part' => 'snippet',
                        'channelId' => $channelId,
                        'maxResults' => $videosPerChannel,
                        'order' => 'date',
                        'type' => 'video',
                        'key' => $this->apiKey
                    ]);

                if ($response->successful()) {
                    $allVideos = $allVideos->merge($response->json()['items'] ?? []);
                } else {
                    Log::warning('YouTube API failed to fetch channel feed', [
                        'channel_id' => $channelId,
                        'status' => $response->status()
                    ]);
                }

            } catch (\Exception $e) {
                Log::error('YouTube API exception while fetching channel feed', [
                    'channel_id' => $channelId,
                    'error' => $e->getMessage()
                ]);
                // Continue to next channel on error
                continue;
            }
        }

        $sortedVideos = $allVideos
            ->sortByDesc(function ($video) {
                return $video['snippet']['publishedAt'] ?? '';
            })
            ->values()
            ->take($totalVideos)
            ->all();

        // Only cache if we got successful results
        if (!empty($sortedVideos)) {
            Cache::put($cacheKey, $sortedVideos, $this->cacheMinutes * 60);
        }

        return $sortedVideos;
    }

    /**
     * Clear all YouTube-related cache
     *
     * @return void
     */
    public function clearCache(): void
    {
        // This is a simplified approach
        // In production, you might want to use cache tags or a more sophisticated approach
        Cache::forget('youtube_feed_mixed_home');
        Cache::forget('youtube_feed_mixed_detail');
        
        Log::info('YouTube cache cleared');
    }
}
