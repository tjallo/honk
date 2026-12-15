<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class CompleteUploadRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'parts' => ['required', 'array', 'list', 'max:64'],
            'parts.*.number' => ['required', 'integer', 'between:1,64', 'distinct'],
            'parts.*.etag' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return list<array{PartNumber: int, ETag: string}>
     */
    public function parts(): array
    {
        /** @var list<array{number: int|string, etag: string}> $parts */
        $parts = $this->validated('parts');

        $parts = array_map(fn (array $part): array => ['PartNumber' => (int) $part['number'], 'ETag' => $part['etag']], $parts);
        usort($parts, fn (array $a, array $b): int => $a['PartNumber'] <=> $b['PartNumber']);

        return $parts;
    }
}
