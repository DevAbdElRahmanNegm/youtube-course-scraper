<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class AiService
{
    private const CHAT_SYSTEM_PROMPT = 'You output only a JSON array of strings. No markdown fences, no keys, no commentary, no trailing text.';

    /**
     * Generate educational course-style title strings to use as YouTube search queries.
     *
     * @return list<string>
     */
    public function generateCourseTitleQueries(string $categoryLabel): array
    {
        $config = $this->resolveChatClientConfig();
        if ($config === null) {
            Log::warning('AI service is not configured: missing AI_API_KEY or AI_ENDPOINT.');

            return [];
        }

        $response = $this->sendCourseTitleChatRequest($config, $categoryLabel);
        if ($response === null) {
            return [];
        }

        if (! $response->successful()) {
            $this->logUnsuccessfulChatResponse($response);

            return [];
        }

        $replyText = $this->extractUsableAssistantReply($response->json());
        if ($replyText === null) {
            Log::warning('AI response did not include usable message content.');

            return [];
        }

        return $this->parseTitlesFromContent($replyText);
    }

    /**
     * @return array{key: string, endpoint: string, timeout: int, model: string}|null
     */
    private function resolveChatClientConfig(): ?array
    {
        $key = config('services.ai.key');
        $endpoint = config('services.ai.endpoint');
        if (! is_string($key) || $key === '' || ! is_string($endpoint) || $endpoint === '') {
            return null;
        }

        $timeout = max(1, (int) config('services.ai.timeout', 60));
        $model = config('services.ai.model', 'gpt-4o-mini');
        if (! is_string($model) || $model === '') {
            $model = 'gpt-4o-mini';
        }

        return [
            'key' => $key,
            'endpoint' => $endpoint,
            'timeout' => $timeout,
            'model' => $model,
        ];
    }

    /**
     * @param  array{key: string, endpoint: string, timeout: int, model: string}  $config
     */
    private function sendCourseTitleChatRequest(array $config, string $categoryLabel): ?Response
    {
        try {
            return Http::withToken($config['key'])
                ->acceptJson()
                ->timeout($config['timeout'])
                ->post($config['endpoint'], $this->buildChatCompletionPayload($config['model'], $categoryLabel));
        } catch (Throwable $e) {
            Log::warning('AI HTTP request failed.', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{model: string, messages: list<array{role: string, content: string}>}
     */
    private function buildChatCompletionPayload(string $model, string $categoryLabel): array
    {
        return [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => self::CHAT_SYSTEM_PROMPT,
                ],
                [
                    'role' => 'user',
                    'content' => $this->buildPrompt($categoryLabel),
                ],
            ],
        ];
    }

    private function logUnsuccessfulChatResponse(Response $response): void
    {
        Log::warning('AI API returned an error response.', [
            'status' => $response->status(),
            'body' => mb_substr($response->body(), 0, 500),
        ]);
    }

    /**
     * @param  mixed  $payload
     */
    private function extractUsableAssistantReply(mixed $payload): ?string
    {
        if (! is_array($payload)) {
            return null;
        }

        $content = $this->extractMessageContentFromPayload($payload);
        if ($content === null || trim($content) === '') {
            return null;
        }

        return $content;
    }

    private function buildPrompt(string $categoryLabel): string
    {
        $categoryLabel = trim($categoryLabel);

        return <<<PROMPT
Generate between 10 and 20 distinct, concise educational course titles that people would use to find YouTube playlists or courses. Focus on the category: "{$categoryLabel}".

Return only a JSON array of strings, for example: ["Title One","Title Two"]

Rules:
- Each item must be a non-empty string (a plausible search phrase or course name).
- No numbering prefixes, no objects, no nested arrays.
- Entire reply must be parseable as JSON.
PROMPT;
    }

    /**
     * @return list<string>
     */
    private function parseTitlesFromContent(string $content): array
    {
        $normalized = $this->normalizeAiContentString($content);
        $decoded = $this->decodeJsonArray($normalized);

        if ($decoded === null) {
            Log::warning('AI response was not valid JSON array text.', [
                'snippet' => mb_substr($normalized, 0, 300),
            ]);

            return [];
        }

        $titles = $this->coerceListOfNonEmptyStrings($decoded);
        if ($titles === []) {
            Log::warning('AI JSON did not contain a usable list of non-empty strings.');

            return [];
        }

        return array_values($titles);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractMessageContentFromPayload(array $payload): ?string
    {
        $choice = $this->firstChatCompletionChoice($payload);
        if ($choice === null) {
            return null;
        }

        return $this->messageBodyFromChoice($choice);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function firstChatCompletionChoice(array $payload): ?array
    {
        $choices = $payload['choices'] ?? null;
        if (! is_array($choices) || $choices === []) {
            return null;
        }

        $first = $choices[0];

        return is_array($first) ? $first : null;
    }

    /**
     * @param  array<string, mixed>  $choice
     */
    private function messageBodyFromChoice(array $choice): ?string
    {
        $message = $choice['message'] ?? null;
        if (! is_array($message)) {
            return null;
        }

        $content = $message['content'] ?? null;
        if (is_string($content)) {
            return $content;
        }

        if (is_array($content)) {
            return $this->stringifyMultimodalContent($content);
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>|mixed>  $parts
     */
    private function stringifyMultimodalContent(array $parts): ?string
    {
        $buffer = '';
        foreach ($parts as $part) {
            if (! is_array($part)) {
                continue;
            }
            if (($part['type'] ?? null) === 'text' && is_string($part['text'] ?? null)) {
                $buffer .= $part['text'];
            }
        }

        return $buffer === '' ? null : $buffer;
    }

    private function normalizeAiContentString(string $content): string
    {
        return $this->stripMarkdownCodeFence(trim($content));
    }

    private function stripMarkdownCodeFence(string $content): string
    {
        $content = preg_replace('/^\s*```(?:json)?\s*/i', '', $content) ?? $content;
        $content = preg_replace('/\s*```\s*$/', '', $content) ?? $content;

        return trim($content);
    }

    /**
     * @return list<mixed>|null
     */
    private function decodeJsonArray(string $text): ?array
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $decoded = $this->tryJsonDecodeToArray($text);
        if ($decoded !== null) {
            return $decoded;
        }

        $extracted = $this->extractBalancedJsonArray($text);
        if ($extracted === null) {
            return null;
        }

        return $this->tryJsonDecodeToArray($extracted);
    }

    /**
     * @return list<mixed>|null
     */
    private function tryJsonDecodeToArray(string $text): ?array
    {
        try {
            $decoded = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    private function extractBalancedJsonArray(string $text): ?string
    {
        $start = strpos($text, '[');
        if ($start === false) {
            return null;
        }

        $depth = 0;
        $length = strlen($text);

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];
            if ($char === '[') {
                $depth++;
            } elseif ($char === ']') {
                $depth--;
                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<mixed>  $decoded
     * @return list<string>
     */
    private function coerceListOfNonEmptyStrings(array $decoded): array
    {
        $items = array_is_list($decoded)
            ? $decoded
            : $this->unwrapSingleArrayProperty($decoded);

        if ($items === null) {
            return [];
        }

        $out = [];
        foreach ($items as $item) {
            if (! is_string($item)) {
                continue;
            }
            $title = trim($item);
            if ($title !== '') {
                $out[] = $title;
            }
        }

        return $out;
    }

    /**
     * Accepts e.g. {"titles":["a","b"]} when there is exactly one array-valued property.
     *
     * @return list<mixed>|null
     */
    private function unwrapSingleArrayProperty(array $decoded): ?array
    {
        if (count($decoded) !== 1) {
            return null;
        }

        $value = reset($decoded);
        if (! is_array($value)) {
            return null;
        }

        return $value;
    }
}
