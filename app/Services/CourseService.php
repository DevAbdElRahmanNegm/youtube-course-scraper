<?php

namespace App\Services;

use App\Http\Requests\StoreCategoryRequest;
use App\Models\Playlist;
use App\Repositories\Contracts\PlaylistRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Throwable;

class CourseService
{
    private const INDEX_PLAYLIST_PAGE_SIZE = 12;

    public function __construct(
        private readonly PlaylistRepositoryInterface $playlistRepository,
        private readonly AiService $aiService,
        private readonly YoutubeService $youtubeService,
    ) {}

    /**
     * Paginated playlists for the dashboard index, newest stored first.
     *
     * @return LengthAwarePaginator<int, Playlist>
     */
    public function paginateNewestPlaylistsForIndex(): LengthAwarePaginator
    {
        return $this->playlistRepository->paginateNewestFirst(self::INDEX_PLAYLIST_PAGE_SIZE);
    }

    /**
     * @return array{playlists: LengthAwarePaginator<int, Playlist>}
     */
    public function buildIndexViewData(): array
    {
        return [
            'playlists' => $this->paginateNewestPlaylistsForIndex(),
        ];
    }

    /**
     * @return array{success: true, summary: array{
     *     total_categories: int,
     *     total_generated_titles: int,
     *     total_fetched_playlists: int,
     *     total_saved_playlists: int,
     * }}
     */
    public function buildFetchCompletionFlash(StoreCategoryRequest $request): array
    {
        return [
            'success' => true,
            'summary' => $this->runDiscoveryFromRequest($request),
        ];
    }

    /**
     * @return array{
     *     total_categories: int,
     *     total_generated_titles: int,
     *     total_fetched_playlists: int,
     *     total_saved_playlists: int,
     * }
     */
    public function runDiscoveryFromRequest(StoreCategoryRequest $request): array
    {
        return $this->runDiscoveryForCategoryLabels($request->normalizedCategoryLines());
    }

    /**
     * @param  list<string>|array<int, string>  $categoryLabels
     * @return array{
     *     total_categories: int,
     *     total_generated_titles: int,
     *     total_fetched_playlists: int,
     *     total_saved_playlists: int,
     * }
     */
    public function runDiscoveryForCategoryLabels(array $categoryLabels): array
    {
        $categoryLabels = $this->sanitizeCategoryLabels($categoryLabels);

        $metrics = [
            'total_categories' => count($categoryLabels),
            'total_generated_titles' => 0,
            'total_fetched_playlists' => 0,
            'total_saved_playlists' => 0,
        ];

        foreach ($categoryLabels as $categoryLabel) {
            try {
                $titleQueries = $this->aiService->generateCourseTitleQueries($categoryLabel);
            } catch (Throwable $e) {
                Log::warning('AI title generation failed for a category.', [
                    'category' => $categoryLabel,
                    'message' => $e->getMessage(),
                ]);

                continue;
            }

            $metrics['total_generated_titles'] += count($titleQueries);

            foreach ($titleQueries as $searchQuery) {
                try {
                    $playlistCandidates = $this->youtubeService->searchPlaylists($searchQuery);
                } catch (Throwable $e) {
                    Log::warning('YouTube playlist search failed for a generated title.', [
                        'category' => $categoryLabel,
                        'title' => $searchQuery,
                        'message' => $e->getMessage(),
                    ]);

                    continue;
                }

                $metrics['total_fetched_playlists'] += count($playlistCandidates);

                foreach ($playlistCandidates as $candidate) {
                    if (! $this->isValidPlaylistSearchHit($candidate)) {
                        continue;
                    }

                    $this->saveDiscoveredPlaylistIfNew(
                        $this->mapSearchHitToPersistableAttributes($candidate, $categoryLabel),
                        $metrics
                    );
                }
            }
        }

        return $metrics;
    }

    /**
     * @param  list<string>|array<int, mixed>  $categoryLabels
     * @return list<string>
     */
    private function sanitizeCategoryLabels(array $categoryLabels): array
    {
        $sanitized = [];

        foreach ($categoryLabels as $label) {
            if (! is_string($label)) {
                continue;
            }

            $trimmed = trim($label);
            if ($trimmed === '') {
                continue;
            }

            $sanitized[] = $trimmed;
        }

        return array_values(array_unique($sanitized));
    }

    /**
     * @param  mixed  $candidate
     */
    private function isValidPlaylistSearchHit(mixed $candidate): bool
    {
        if (! is_array($candidate)) {
            return false;
        }

        $playlistId = $candidate['playlist_id'] ?? null;

        return is_string($playlistId) && $playlistId !== '';
    }

    /**
     * @param  array{playlist_id: string, title?: string, description?: string, thumbnail?: string, channel_name?: string}  $searchHit
     * @return array<string, mixed>
     */
    private function mapSearchHitToPersistableAttributes(array $searchHit, string $categoryLabel): array
    {
        $description = isset($searchHit['description']) && is_string($searchHit['description'])
            ? $searchHit['description']
            : '';
        $thumbnail = isset($searchHit['thumbnail']) && is_string($searchHit['thumbnail'])
            ? $searchHit['thumbnail']
            : '';

        return [
            'playlist_id' => $searchHit['playlist_id'],
            'title' => isset($searchHit['title']) && is_string($searchHit['title']) ? $searchHit['title'] : '',
            'description' => $description === '' ? null : $description,
            'thumbnail' => $thumbnail === '' ? null : $thumbnail,
            'channel_name' => isset($searchHit['channel_name']) && is_string($searchHit['channel_name'])
                ? $searchHit['channel_name']
                : '',
            'category' => $categoryLabel,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array{
     *     total_categories: int,
     *     total_generated_titles: int,
     *     total_fetched_playlists: int,
     *     total_saved_playlists: int,
     * }  $metrics
     */
    private function saveDiscoveredPlaylistIfNew(array $attributes, array &$metrics): void
    {
        $youTubePlaylistId = $attributes['playlist_id'];
        if (! is_string($youTubePlaylistId) || $youTubePlaylistId === '') {
            return;
        }

        if ($this->playlistRepository->findByYouTubePlaylistId($youTubePlaylistId) !== null) {
            return;
        }

        try {
            $this->playlistRepository->create($attributes);
            $metrics['total_saved_playlists']++;
        } catch (QueryException $e) {
            if ($this->indicatesDuplicatePlaylistId($e)) {
                return;
            }

            Log::warning('Failed to save playlist.', [
                'playlist_id' => $youTubePlaylistId,
                'message' => $e->getMessage(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to save playlist.', [
                'playlist_id' => $youTubePlaylistId,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function indicatesDuplicatePlaylistId(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'unique')
            && str_contains($message, 'playlist');
    }
}
