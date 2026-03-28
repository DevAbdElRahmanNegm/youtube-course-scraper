<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} — Playlist discovery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        :root {
            --ds-page-bg: #eef0f3;
            --ds-surface: #ffffff;
            --ds-border: rgba(15, 23, 42, 0.09);
            --ds-border-strong: rgba(15, 23, 42, 0.14);
            --ds-heading: #0f172a;
            --ds-muted: #64748b;
            --ds-radius: 0.75rem;
            --ds-radius-sm: 0.5rem;
            --ds-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 16px rgba(15, 23, 42, 0.06);
            --ds-shadow-hover: 0 4px 8px rgba(15, 23, 42, 0.05), 0 12px 28px rgba(15, 23, 42, 0.09);
            --ds-focus: rgba(13, 110, 253, 0.22);
        }

        body.ds-app {
            font-family: "Source Sans 3", system-ui, -apple-system, "Segoe UI", sans-serif;
            background: var(--ds-page-bg);
            color: #334155;
            -webkit-font-smoothing: antialiased;
        }

        .ds-header {
            background: var(--ds-surface);
            border-bottom: 1px solid var(--ds-border);
        }

        .ds-header__title {
            color: var(--ds-heading);
            letter-spacing: -0.02em;
        }

        .ds-header__meta {
            color: var(--ds-muted);
            font-size: 0.875rem;
            line-height: 1.45;
            max-width: 36rem;
        }

        .ds-count-badge {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: var(--ds-muted);
            background: var(--ds-page-bg);
            border: 1px solid var(--ds-border);
            padding: 0.35rem 0.65rem;
            border-radius: 999px;
        }

        .ds-main {
            padding-top: 1.75rem;
            padding-bottom: 3rem;
        }

        .ds-panel {
            background: var(--ds-surface);
            border: 1px solid var(--ds-border);
            border-radius: var(--ds-radius);
            box-shadow: var(--ds-shadow);
        }

        .ds-panel__head {
            padding: 1.25rem 1.25rem 0;
        }

        .ds-panel__body {
            padding: 1rem 1.25rem 1.25rem;
        }

        .ds-eyebrow {
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--ds-muted);
            margin-bottom: 0.35rem;
        }

        .ds-panel .form-control {
            border-color: var(--ds-border-strong);
            border-radius: var(--ds-radius-sm);
            font-size: 0.875rem;
            line-height: 1.5;
            padding: 0.65rem 0.85rem;
            resize: vertical;
            min-height: 12rem;
        }

        .ds-panel .form-control:focus {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.2rem var(--ds-focus);
        }

        .ds-panel .form-control::placeholder {
            color: #94a3b8;
        }

        .ds-btn-fetch {
            font-weight: 600;
            font-size: 0.9375rem;
            letter-spacing: 0.01em;
            padding-top: 0.65rem;
            padding-bottom: 0.65rem;
            border-radius: var(--ds-radius-sm);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        }

        .ds-btn-fetch:hover {
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.12);
        }

        .ds-section-title {
            color: var(--ds-heading);
            letter-spacing: -0.015em;
        }

        .ds-section-meta {
            color: var(--ds-muted);
            font-size: 0.8125rem;
        }

        .ds-alert {
            border-radius: var(--ds-radius);
            border: 1px solid transparent;
        }

        .ds-alert--success {
            background: #f0fdf4;
            border-color: rgba(22, 163, 74, 0.2);
            color: #14532d;
        }

        .ds-alert--danger {
            background: #fef2f2;
            border-color: rgba(220, 38, 38, 0.18);
            color: #7f1d1d;
        }

        .ds-alert__stats {
            color: #166534;
            font-size: 0.8125rem;
            line-height: 1.65;
        }

        .ds-alert__stats strong {
            color: #14532d;
            font-weight: 700;
        }

        .ds-card-playlist {
            background: var(--ds-surface);
            border: 1px solid var(--ds-border);
            border-radius: var(--ds-radius);
            box-shadow: var(--ds-shadow);
            transition: box-shadow 0.2s ease, transform 0.2s ease, border-color 0.2s ease;
        }

        .ds-card-playlist:hover {
            box-shadow: var(--ds-shadow-hover);
            transform: translateY(-2px);
            border-color: var(--ds-border-strong);
        }

        .ds-card-playlist .ratio {
            background: linear-gradient(145deg, #f1f5f9 0%, #e2e8f0 100%);
        }

        .card-playlist-img {
            height: 100%;
            width: 100%;
            object-fit: cover;
        }

        .ds-card-playlist__body {
            padding: 1rem 1.1rem 1.15rem;
        }

        .ds-card-playlist__title a {
            color: var(--ds-heading);
            font-weight: 600;
            line-height: 1.35;
            transition: color 0.15s ease;
        }

        .ds-card-playlist__title a:hover {
            color: #0d6efd;
        }

        .ds-card-playlist__channel {
            font-size: 0.8125rem;
            color: var(--ds-muted);
        }

        .ds-category-pill {
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            color: #475569;
            background: #f1f5f9;
            border: 1px solid var(--ds-border);
            padding: 0.25rem 0.55rem;
            border-radius: 999px;
        }

        .playlist-desc {
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
            font-size: 0.8125rem;
            line-height: 1.55;
            color: var(--ds-muted);
        }

        .ds-empty {
            background: var(--ds-surface);
            border: 1px dashed var(--ds-border-strong);
            border-radius: var(--ds-radius);
            color: var(--ds-muted);
        }

        .ds-pagination-wrap .pagination {
            margin-bottom: 0;
        }

        .ds-pagination-wrap .page-link {
            border-radius: var(--ds-radius-sm);
            font-size: 0.875rem;
        }
    </style>
</head>
<body class="ds-app">
<header class="ds-header">
    <div class="container py-3 py-md-4">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <p class="ds-eyebrow mb-0">Playlist library</p>
                <h1 class="ds-header__title h4 mb-0 fw-semibold">{{ config('app.name') }}</h1>
                <p class="ds-header__meta mb-0 mt-2">Discover and store educational YouTube playlists. Enter categories, run a fetch, and browse results below.</p>
            </div>
            @if ($playlists->total() > 0)
                <span class="ds-count-badge">{{ $playlists->total() }} saved</span>
            @endif
        </div>
    </div>
</header>

<main class="container ds-main">
    @if (session('success') && is_array(session('summary')))
        @php
            $summary = session('summary');
        @endphp
        <div class="alert ds-alert ds-alert--success mb-4" role="alert">
            <strong class="d-block mb-1">Fetch completed</strong>
            <p class="ds-alert__stats mb-0">
                <span class="text-nowrap">Categories <strong>{{ $summary['total_categories'] ?? 0 }}</strong></span>
                <span class="text-secondary mx-1 opacity-50">·</span>
                <span class="text-nowrap">Titles <strong>{{ $summary['total_generated_titles'] ?? 0 }}</strong></span>
                <span class="text-secondary mx-1 opacity-50">·</span>
                <span class="text-nowrap">Fetched <strong>{{ $summary['total_fetched_playlists'] ?? 0 }}</strong></span>
                <span class="text-secondary mx-1 opacity-50">·</span>
                <span class="text-nowrap">New saves <strong>{{ $summary['total_saved_playlists'] ?? 0 }}</strong></span>
            </p>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert ds-alert ds-alert--danger mb-4" role="alert">
            <strong class="d-block mb-2">Please correct the following</strong>
            <ul class="mb-0 small ps-3 opacity-90">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4 g-xl-5">
        <div class="col-12 col-lg-4 col-xl-3">
            <div class="ds-panel sticky-lg-top" style="top: 1.25rem;">
                <div class="ds-panel__head">
                    <p class="ds-eyebrow mb-0">Input</p>
                    <h2 class="h6 fw-semibold ds-section-title mb-0">New fetch</h2>
                    <p class="text-secondary small mt-2 mb-0">One category per line. Blank lines are ignored.</p>
                </div>
                <form action="{{ route('courses.fetch') }}" method="post" class="ds-panel__body pt-2">
                    @csrf
                    <label for="categories" class="form-label small fw-semibold text-secondary mb-1">Categories</label>
                    <textarea
                        class="form-control @error('categories') is-invalid @enderror"
                        id="categories"
                        name="categories"
                        rows="11"
                        required
                        placeholder="Machine learning&#10;Organic chemistry&#10;Linear algebra">{{ old('categories') }}</textarea>
                    @error('categories')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    <button type="submit" class="btn btn-primary ds-btn-fetch w-100 mt-3">Start Fetching</button>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-8 col-xl-9">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                <div>
                    <p class="ds-eyebrow mb-0">Library</p>
                    <h2 class="h5 fw-semibold ds-section-title mb-0">Stored playlists</h2>
                </div>
                @if ($playlists->total() > 0)
                    <span class="ds-section-meta">Page {{ $playlists->currentPage() }} of {{ $playlists->lastPage() }}</span>
                @endif
            </div>

            @forelse ($playlists as $playlist)
                @if ($loop->first)
                    <div class="row row-cols-1 row-cols-md-2 row-cols-xxl-3 g-3">
                @endif
                <div class="col">
                    <article class="card h-100 ds-card-playlist border-0 overflow-hidden">
                        <div class="ratio ratio-16x9">
                            @if ($playlist->thumbnail)
                                <img src="{{ $playlist->thumbnail }}" alt="" class="card-playlist-img">
                            @else
                                <div class="d-flex align-items-center justify-content-center small text-secondary">
                                    No thumbnail
                                </div>
                            @endif
                        </div>
                        <div class="card-body ds-card-playlist__body d-flex flex-column">
                            <h3 class="card-title ds-card-playlist__title h6 mb-2">
                                <a href="https://www.youtube.com/playlist?list={{ urlencode($playlist->playlist_id) }}"
                                   class="text-decoration-none stretched-link"
                                   target="_blank" rel="noopener noreferrer">
                                    {{ $playlist->title ?: 'Untitled playlist' }}
                                </a>
                            </h3>
                            <p class="ds-card-playlist__channel mb-2">
                                {{ $playlist->channel_name ?: 'Unknown channel' }}
                            </p>
                            <p class="mb-2">
                                <span class="ds-category-pill">{{ $playlist->category }}</span>
                            </p>
                            @if ($playlist->description)
                                <p class="playlist-desc mb-0 flex-grow-1">{{ $playlist->description }}</p>
                            @else
                                <p class="playlist-desc fst-italic mb-0 flex-grow-1 opacity-75">No description</p>
                            @endif
                        </div>
                    </article>
                </div>
                @if ($loop->last)
                    </div>
                @endif
            @empty
                <div class="ds-empty">
                    <div class="text-center py-5 px-4">
                        <p class="mb-1 fw-semibold text-body-secondary">No playlists yet</p>
                        <p class="small mb-0">Add categories in the panel and choose <strong>Start Fetching</strong> to build your library.</p>
                    </div>
                </div>
            @endforelse

            @if ($playlists->hasPages())
                <div class="d-flex justify-content-center mt-4 ds-pagination-wrap">
                    {{ $playlists->withQueryString()->links() }}
                </div>
            @endif
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
</body>
</html>
