<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class InviteUserRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string|\Closure>>
     */
    public function rules(): array
    {
        return ['email' => ['required', 'string', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
            $existing = User::query()->where('email', $value)->first();

            if ($existing !== null && ! $existing->isInvited()) {
                $fail(__('There is already an account with this email address.'));
            }
        }]];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower($this->string('email')->toString())]);
    }
}
