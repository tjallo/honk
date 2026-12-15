<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class QuotaRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        // Megabytes; empty goes back to the default.
        return ['megabytes' => ['nullable', 'integer', 'min:0', 'max:1048576']];
    }
}
