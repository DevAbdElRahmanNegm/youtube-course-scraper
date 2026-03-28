<?php

namespace App\Repositories\Contracts;

use App\Models\Playlist;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PlaylistRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Playlist;

    public function findByYouTubePlaylistId(string $youTubePlaylistId): ?Playlist;

    /**
     * @return LengthAwarePaginator<int, Playlist>
     */
    public function paginateNewestFirst(int $perPage): LengthAwarePaginator;

    public function deleteAll(): void;
}
