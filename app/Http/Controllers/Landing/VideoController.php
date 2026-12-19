<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Services\YoutubeService;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    protected YoutubeService $youtubeService;

    public function __construct(YoutubeService $youtubeService)
    {
        $this->youtubeService = $youtubeService;
    }

    public function show($videoId)
    {
        $currentVideo = $this->youtubeService->getVideoDetails($videoId);

        if (!$currentVideo) {
            return redirect('/')->with('error', 'Video tidak ditemukan atau YouTube API sedang tidak tersedia.');
        }

        $youtubeVideos = $this->youtubeService->getMixedChannelFeed(20, 10);

        $relatedVideos = collect($youtubeVideos)->filter(function ($video) use ($videoId) {
            return data_get($video, 'id.videoId') !== $videoId;
        });

        return view('pages.detail-watch', compact('currentVideo', 'relatedVideos'));
    }
}
