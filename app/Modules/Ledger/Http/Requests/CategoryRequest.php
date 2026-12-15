<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Requests;

use App\Modules\Ledger\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CategoryRequest extends FormRequest
{
    /**
     * The form shows a built-in category by its translated name; saved unchanged, it keeps its own.
     */
    protected function prepareForValidation(): void
    {
        $category = $this->route('category');

        if ($category instanceof Category && $this->input('name') === $category->displayName()) {
            $this->merge(['name' => $category->name]);
        }
    }

    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('categories')
                    ->where('user_id', $this->user()?->id)
                    ->ignore($this->route('category')),
            ],
            'is_fixed' => ['boolean'],
        ];
    }
}
