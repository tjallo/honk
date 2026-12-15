<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use DateTimeZone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegionUpdateRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'timezone' => ['required', Rule::in(DateTimeZone::listIdentifiers())],
            'currency' => ['required', Rule::in(config()->array('honk.currencies'))],
        ];
    }
}
