<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RoleRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string|\Stringable>>
     */
    public function rules(): array
    {
        return ['role' => ['required', Rule::enum(UserRole::class)]];
    }
}
