# YouTube Course Scraper

A Laravel web application for discovering educational YouTube playlists. You enter categories (one per line); the app uses an AI model to propose search-style course titles, queries the **YouTube Data API v3** for matching playlists, and stores results in your database. The main screen lists saved playlists with pagination.

## Features

- **Category-driven discovery** — Paste multiple categories; each line is normalized and processed.
- **AI-generated search phrases** — Large language model returns a JSON array of educational course-style titles used as YouTube search queries.
- **Playlist search** — Up to two playlists per query via the YouTube Data API (`search`, type `playlist`).
- **Persistent library** — Playlists deduplicated by YouTube `playlist_id` and shown in a responsive dashboard-style UI (Bootstrap 5).
- **Deduplication** — Enforced using a **unique constraint** on `playlist_id` at the database level, in addition to application checks before insert.
- **Summary feedback** — After a fetch run, the UI shows counts for categories processed, titles generated, playlists fetched, and newly saved rows.
- **Layered architecture** — Thin controllers, business logic in services, data access in repositories, validation in form requests.

## Tech stack

| Area | Choice |
|------|--------|
| Runtime | PHP **8.2+** |
| Framework | **Laravel 12** |
| HTTP client | Laravel **HTTP** facade (`Illuminate\Support\Facades\Http`) |
| Database | **SQLite** by default (configurable to MySQL/PostgreSQL) |
| Frontend | **Blade** templates, **Bootstrap 5** (CDN), light custom CSS |
| Pagination | Laravel paginator, **Bootstrap 5** view (configured in `AppServiceProvider`) |

## Design decisions

- **SQLite by default** — Chosen for simplicity and fast local setup while evaluating the app; you can switch to MySQL or PostgreSQL via Laravel’s database configuration when you need concurrent writes or a shared deployment database.
- **Service + repository pattern** — Services own orchestration and business rules; repositories perform persistence only. That separation keeps controllers thin and makes testing and future refactors easier.
- **Validated AI output** — LLM replies are parsed defensively (structure checks, JSON validation, trimming, optional markdown-fence stripping) so only clean, usable string lists flow into YouTube search and storage.

## Installation

1. **Clone the repository** and enter the project directory.

2. **Install PHP dependencies**

   ```bash
   composer install
   ```

3. **Environment file**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Application key** is required for encryption and sessions; `key:generate` writes `APP_KEY` to `.env`.

5. **Database** — For SQLite (default), ensure the file exists:

   ```bash
   touch database/database.sqlite
   ```

   Confirm `DB_CONNECTION=sqlite` and that `DB_DATABASE` points at your SQLite path if you customize it (see Laravel docs for full `.env` database options).

6. **Run migrations** (see below).

7. **Optional: front-end assets** — Vite is available for default Laravel assets; this app’s main UI uses Bootstrap from a CDN. If you use the Composer `setup` script, it runs `npm install` and `npm run build` for the stock Vite pipeline.

### One-shot setup (Composer script)

```bash
composer run setup
```

This runs `composer install`, copies `.env` if missing, generates the app key, migrates, and builds npm assets. Adjust or skip steps if you already configured the environment.

## Environment variables

Standard Laravel variables apply (`APP_*`, `DB_*`, `SESSION_*`, `CACHE_*`, etc.). Copy `.env.example` and tune for your environment.

### Application

| Variable | Purpose |
|----------|---------|
| `APP_NAME` | Application name |
| `APP_ENV` | `local`, `production`, etc. |
| `APP_KEY` | Encryption key (`php artisan key:generate`) |
| `APP_DEBUG` | Verbose errors in local only |
| `APP_URL` | Base URL used for URL generation |

### Database

| Variable | Purpose |
|----------|---------|
| `DB_CONNECTION` | Default `sqlite` in `.env.example` |
| `DB_DATABASE` | Path to SQLite file or database name for other drivers |

Session, cache, and queue default to **database** drivers in `.env.example`; run migrations so related tables exist.

### AI (LLM)

| Variable | Purpose |
|----------|---------|
| `AI_API_KEY` | Bearer token for the chat API |
| `AI_ENDPOINT` | Chat completions URL (default: OpenAI) |
| `AI_MODEL` | Model identifier sent in the request body |
| `AI_TIMEOUT` | Request timeout in seconds |

Values are read through `config/services.php` under the `ai` key.

### YouTube Data API

| Variable | Purpose |
|----------|---------|
| `YOUTUBE_API_KEY` | Google API key with YouTube Data API v3 enabled |
| `YOUTUBE_DATA_API_BASE_URL` | API root (default: `https://www.googleapis.com/youtube/v3`) |
| `YOUTUBE_API_TIMEOUT` | HTTP timeout in seconds |

Values are read through `config/services.php` under the `youtube` key.

## API keys configuration

### OpenAI (default AI setup)

1. Create an API key in the [OpenAI platform](https://platform.openai.com/api-keys).
2. Set `AI_API_KEY` in `.env`.
3. Defaults target OpenAI’s chat completions endpoint and a small, cost-effective model (`gpt-4o-mini` in `.env.example`). Change `AI_MODEL` or `AI_ENDPOINT` if you use another OpenAI-compatible gateway (same JSON shape: `model` + `messages`).

Without a valid key or on API errors, the app logs warnings and continues with empty title lists for affected categories (no hard crash).

### YouTube Data API v3

1. In [Google Cloud Console](https://console.cloud.google.com/), create a project (or pick an existing one).
2. Enable **YouTube Data API v3**.
3. Create credentials → **API key**; restrict the key to that API in production.
4. Set `YOUTUBE_API_KEY` in `.env`.

Search calls use the `search` resource with `type=playlist` and `maxResults=2` per generated title. Quotas apply per Google’s policy.

## Migrations

Create / update tables:

```bash
php artisan migrate
```

Fresh install with SQLite:

```bash
touch database/database.sqlite
php artisan migrate
```

Rollback last batch:

```bash
php artisan migrate:rollback
```

## How to run the app

### Development (PHP server only)

```bash
php artisan serve
```

Visit `http://127.0.0.1:8000` (or the URL Artisan prints).

### Full stack dev (server, queue, logs, Vite)

```bash
composer run dev
```

Uses `concurrently` to run `php artisan serve`, queue worker, `pail`, and `npm run dev`. Use this if you rely on queues or Vite HMR for other assets.

### Production checklist

- Set `APP_ENV=production`, `APP_DEBUG=false`.
- Run `php artisan config:cache` and `php artisan route:cache` when appropriate.
- Configure a real database and run `php artisan migrate --force`.
- Keep API keys out of version control; use `.env` or your host’s secret store.

## Notes: AI and YouTube integrations

### AI service (`App\Services\AiService`)

- Sends a **chat-completions-style** POST (OpenAI-compatible): `model`, `messages` (system + user).
- Asks the model for a **plain JSON array of strings** (course-style titles). Responses are parsed defensively (markdown fences stripped, JSON validated, non-strings dropped).
- Configuration lives in `config/services.php` → `ai`, driven by `AI_*` environment variables.

### YouTube service (`App\Services\YoutubeService`)

- Calls `GET {base_url}/search` with `part=snippet`, `type=playlist`, `q`, `maxResults=2`, and `key`.
- Maps each item to `playlist_id`, `title`, `description`, `thumbnail`, `channel_name` for persistence.

### Orchestration (`App\Services\CourseService`)

- For each category: AI titles → for each title, YouTube search → service checks `playlist_id`, then `create` via the repository (duplicates skipped; unique races handled with a DB constraint check).
- Partial failures (HTTP errors, bad JSON, DB issues) are logged; processing continues for other categories and titles.

## Future improvements

- **Background jobs** — Queue long-running fetch operations so the HTTP request returns quickly and work retries safely on failure.
- **AI response caching** — Cache model output per category (or prompt hash) to reduce API cost and latency for repeated runs.
- **Category filtering** — Let users filter or search the stored playlist library by category on the index page.

## Project structure overview

```text
app/
├── Http/
│   ├── Controllers/
│   │   └── Web/
│   │       └── CourseController.php    # Thin: index view + fetch redirect
│   └── Requests/
│       └── StoreCategoryRequest.php    # Validates categories textarea
├── Models/
│   └── Playlist.php                    # Eloquent model for stored playlists
├── Providers/
│   └── AppServiceProvider.php          # Bindings + default Bootstrap pagination
├── Repositories/
│   ├── Contracts/
│   │   └── PlaylistRepositoryInterface.php
│   └── PlaylistRepository.php          # DB access only
└── Services/
    ├── AiService.php                   # LLM HTTP + JSON parsing
    ├── CourseService.php               # Discovery pipeline + paginated listing
    └── YoutubeService.php              # YouTube Data API v3 search

database/migrations/                    # Schema including `playlists` table
resources/views/courses/
└── index.blade.php                     # Main dashboard UI

routes/web.php                          # GET / , POST /courses
config/services.php                     # `ai` and `youtube` config from env
```

**Request flow**

1. `GET /` → `CourseController@index` → `CourseService::buildIndexViewData()` → repository → Blade with paginated playlists.
2. `POST /courses` (`courses.fetch`) → `StoreCategoryRequest` → `CourseService::buildFetchCompletionFlash()` / `runDiscoveryFromRequest()` → redirect back with flash summary.

---

MIT License (same as Laravel skeleton unless you change it).
