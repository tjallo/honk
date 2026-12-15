<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Support\Locale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class LocaleUpdateRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return ['locale' => ['required', Rule::enum(Locale::class)]];
    }
}
