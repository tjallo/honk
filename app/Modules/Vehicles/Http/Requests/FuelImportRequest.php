<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use App\Models\User;
use App\Modules\Vehicles\FuelCsv;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FuelImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $vehicle = $this->route('vehicle');
        $user = $this->user();

        abort_unless($vehicle instanceof Vehicle && $user instanceof User && $vehicle->user_id === $user->id, 404);

        return true;
    }

    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:1024', 'extensions:csv,txt'],
            'mapping' => ['nullable', 'array:'.implode(',', FuelCsv::FIELDS)],
            'mapping.*' => ['nullable', 'integer', 'min:0'],
            'date_format' => ['nullable', Rule::in(FuelCsv::DATE_FORMATS)],
            'confirm' => ['boolean'],
        ];
    }

    public function contents(): string
    {
        return (string) $this->file('file')?->get();
    }

    /**
     * The columns the user picked, or null before they have seen a preview.
     *
     * @return array<string, int|null>|null
     */
    public function mapping(): ?array
    {
        if (! $this->filled('date_format')) {
            return null;
        }

        $mapping = [];

        foreach (FuelCsv::FIELDS as $field) {
            $mapping[$field] = $this->filled("mapping.{$field}") ? $this->integer("mapping.{$field}") : null;
        }

        return $mapping;
    }
}
