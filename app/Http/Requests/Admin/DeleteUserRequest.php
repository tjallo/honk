<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DeleteUserRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string|\Stringable>>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'email' => ['required', 'string', Rule::in([$user instanceof User ? $user->email : ''])],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.in' => __('That is not the email address of this user.')];
    }
}
