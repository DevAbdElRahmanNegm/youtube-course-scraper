<?php

namespace App\Repositories;

use App\Models\Playlist;
use App\Repositories\Contracts\PlaylistRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PlaylistRepository implements PlaylistRepositoryInterface
{
    public function __construct(
        private readonly Playlist $playlist,
    ) {}

    public function create(array $attributes): Playlist
    {
        return $this->playlist->newQuery()->create($attributes);
    }

    public function findByYouTubePlaylistId(string $youTubePlaylistId): ?Playlist
    {
        return $this->playlist->newQuery()
            ->where('playlist_id', $youTubePlaylistId)
            ->first();
    }

    public function paginateNewestFirst(int $perPage): LengthAwarePaginator
    {
        return $this->playlist->newQuery()
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function deleteAll(): void
    {
        $this->playlist->newQuery()->delete();
    }
}
