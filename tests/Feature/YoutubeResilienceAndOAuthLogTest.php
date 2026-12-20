<?php

// MR-ADP-02

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('MR-ADP-02-A: YoutubeService dapat di-resolve dari service container', function () {
    expect(class_exists(\App\Services\YoutubeService::class))->toBeTrue();

    $service = app(\App\Services\YoutubeService::class);

    expect($service)->toBeInstanceOf(\App\Services\YoutubeService::class);
});

test('MR-ADP-02-B: getMixedChannelFeed mengembalikan array kosong saat API key tidak dikonfigurasi', function () {
    Config::set('services.youtube.api_key', '');
    Config::set('services.youtube.channels', ['malaka' => 'UC123', 'narasi' => 'UC456']);

    $service = new \App\Services\YoutubeService();
    $result  = $service->getMixedChannelFeed();

    expect($result)->toBeArray()->toBeEmpty();
});

test('MR-ADP-02-C: getMixedChannelFeed mengembalikan array kosong saat YouTube API mengembalikan error 500', function () {
    Config::set('services.youtube.api_key', 'fake-key');
    Config::set('services.youtube.channels', ['malaka' => 'UC123']);

    Http::fake([
        'www.googleapis.com/*' => Http::response([], 500),
    ]);

    $service = new \App\Services\YoutubeService();
    $result  = $service->getMixedChannelFeed();

    expect($result)->toBeArray()->toBeEmpty();
});

test('MR-ADP-02-D: getMixedChannelFeed tidak menyimpan cache saat semua request API gagal', function () {
    Config::set('services.youtube.api_key', 'fake-key');
    Config::set('services.youtube.channels', ['malaka' => 'UC999']);

    Http::fake([
        'www.googleapis.com/*' => Http::response([], 503),
    ]);

    Cache::flush();

    $service = new \App\Services\YoutubeService();
    $service->getMixedChannelFeed();

    $channelIds  = ['UC999'];
    $expectedKey = 'youtube_feed_mixed_' . md5(implode(',', $channelIds) . 20);

    expect(Cache::has($expectedKey))->toBeFalse();
});

test('MR-ADP-02-E: getVideoDetails mengembalikan null saat API key tidak dikonfigurasi', function () {
    Config::set('services.youtube.api_key', '');

    $service = new \App\Services\YoutubeService();
    $result  = $service->getVideoDetails('dQw4w9WgXcQ');

    expect($result)->toBeNull();
});

test('MR-ADP-02-F: getVideoDetails mengembalikan null saat terjadi exception HTTP (timeout simulasi)', function () {
    Config::set('services.youtube.api_key', 'fake-key');

    Http::fake([
        'www.googleapis.com/*' => fn() => throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out'),
    ]);

    Cache::flush();

    $service = new \App\Services\YoutubeService();
    $result  = $service->getVideoDetails('someVideoId');

    expect($result)->toBeNull();
});

test('MR-ADP-02-G: GoogleController callback tidak menampilkan pesan exception mentah saat OAuth gagal', function () {
    $response = $this->get('/auth/google/callback?error=access_denied&state=invalid_state');

    $response->assertRedirect();

    $location = $response->headers->get('Location') ?? '';
    expect($location)
        ->not->toContain('Exception')
        ->not->toContain('Illuminate')
        ->not->toContain('stack')
        ->not->toContain('trace');

    $content = $response->getContent();
    expect($content)
        ->not->toContain('Symfony\Component')
        ->not->toContain('getMessage');
});
