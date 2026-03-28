<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class YoutubeService
{
    private const MAX_PLAYLISTS_PER_SEARCH = 2;

    /**
     * Search YouTube playlists via Data API v3.
     *
     * @return list<array{playlist_id: string, title: string, description: string, thumbnail: string, channel_name: string}>
     */
    public function searchPlaylists(string $searchQuery): array
    {
        $searchQuery = trim($searchQuery);
        if ($searchQuery === '') {
            return [];
        }

        $key = config('services.youtube.key');
        if (! is_string($key) || $key === '') {
            Log::warning('YouTube API is not configured: missing YOUTUBE_API_KEY.');

            return [];
        }

        $baseUrl = $this->resolveApiBaseUrl();
        $timeout = max(1, (int) config('services.youtube.timeout', 30));

        try {
            $response = Http::acceptJson()
                ->timeout($timeout)
                ->get("{$baseUrl}/search", [
                    'part' => 'snippet',
                    'type' => 'playlist',
                    'q' => $searchQuery,
                    'maxResults' => self::MAX_PLAYLISTS_PER_SEARCH,
                    'key' => $key,
                ]);
        } catch (Throwable $e) {
            Log::warning('YouTube API HTTP request failed.', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        if (! $response->successful()) {
            $this->logSearchApiError($response->status(), $response->json(), $response->body());

            return [];
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            Log::warning('YouTube API response was not valid JSON.');

            return [];
        }

        $items = $payload['items'] ?? null;
        if (! is_array($items)) {
            return [];
        }

        $normalizedPlaylists = [];
        foreach ($items as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }
            $playlistShape = $this->mapSearchApiItemToPlaylist($rawItem);
            if ($playlistShape !== null) {
                $normalizedPlaylists[] = $playlistShape;
            }
        }

        return $normalizedPlaylists;
    }

    private function resolveApiBaseUrl(): string
    {
        $configured = config('services.youtube.base_url', 'https://www.googleapis.com/youtube/v3');

        return rtrim(is_string($configured) ? $configured : 'https://www.googleapis.com/youtube/v3', '/');
    }

    /**
     * @param  array<string, mixed>  $rawItem
     * @return array{playlist_id: string, title: string, description: string, thumbnail: string, channel_name: string}|null
     */
    private function mapSearchApiItemToPlaylist(array $rawItem): ?array
    {
        $resourceId = $rawItem['id'] ?? null;
        if (! is_array($resourceId)) {
            return null;
        }

        $playlistId = $resourceId['playlistId'] ?? null;
        if (! is_string($playlistId) || $playlistId === '') {
            return null;
        }

        $snippet = $rawItem['snippet'] ?? null;
        if (! is_array($snippet)) {
            return null;
        }

        return [
            'playlist_id' => $playlistId,
            'title' => $this->stringFromSnippet($snippet, 'title'),
            'description' => $this->stringFromSnippet($snippet, 'description'),
            'thumbnail' => $this->pickBestThumbnailUrl($snippet['thumbnails'] ?? null),
            'channel_name' => $this->stringFromSnippet($snippet, 'channelTitle'),
        ];
    }

    /**
     * @param  array<string, mixed>  $snippet
     */
    private function stringFromSnippet(array $snippet, string $fieldKey): string
    {
        $value = $snippet[$fieldKey] ?? null;

        return is_string($value) ? $value : '';
    }

    /**
     * @param  mixed  $thumbnails
     */
    private function pickBestThumbnailUrl(mixed $thumbnails): string
    {
        if (! is_array($thumbnails)) {
            return '';
        }

        foreach (['maxres', 'high', 'standard', 'medium', 'default'] as $sizeKey) {
            $entry = $thumbnails[$sizeKey] ?? null;
            if (is_array($entry)) {
                $url = $entry['url'] ?? null;
                if (is_string($url) && $url !== '') {
                    return $url;
                }
            }
        }

        return '';
    }

    /**
     * @param  array<string, mixed>|null  $json
     */
    private function logSearchApiError(int $httpStatus, mixed $json, string $rawBody): void
    {
        $apiMessage = null;
        if (is_array($json)) {
            $error = $json['error'] ?? null;
            if (is_array($error) && isset($error['message']) && is_string($error['message'])) {
                $apiMessage = $error['message'];
            }
        }

        Log::warning('YouTube API returned an error response.', [
            'status' => $httpStatus,
            'message' => $apiMessage ?? mb_substr($rawBody, 0, 400),
        ]);
    }
}
