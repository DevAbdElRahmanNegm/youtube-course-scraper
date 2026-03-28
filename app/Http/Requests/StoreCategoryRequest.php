<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categories' => ['required', 'string'],
        ];
    }

    /**
     * @return list<string>
     */
    public function normalizedCategoryLines(): array
    {
        return self::nonEmptyTrimmedLines($this->validated('categories'));
    }

    /**
     * Split a multiline string into non-empty, trimmed lines.
     *
     * @return list<string>
     */
    public static function nonEmptyTrimmedLines(string $multiline): array
    {
        $rawLines = preg_split('/\R/u', $multiline) ?: [];

        $trimmedLines = array_map(trim(...), $rawLines);

        return array_values(array_filter($trimmedLines, static fn (string $line): bool => $line !== ''));
    }
}
