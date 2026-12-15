<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Modules\Ledger\Models\Category;
use App\Modules\Vehicles\Models\FuelGrade;
use App\Support\Locale;
use App\Support\Region;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

final class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a new user with their default categories.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $input['email'] = strtolower(is_string($input['email'] ?? null) ? $input['email'] : '');

        /** @var array{name: string, email: string, password: string, locale?: string|null, timezone?: string|null} $valid */
        $valid = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class), $this->allowedEmailDomain(...)],
            'password' => $this->passwordRules(),
            'locale' => ['nullable', Rule::enum(Locale::class)],
            'timezone' => ['nullable', Rule::in(\DateTimeZone::listIdentifiers())],
            'terms' => ['accepted'],
        ])->validate();

        return DB::transaction(function () use ($valid): User {
            $user = new User([
                'name' => $valid['name'],
                'email' => $valid['email'],
                'password' => $valid['password'],
            ]);
            $user->locale = $valid['locale'] ?? app()->getLocale();
            $user->terms_accepted_at = now();
            if (isset($valid['timezone'])) {
                $user->timezone = $valid['timezone'];
                $user->currency = Region::currencyFor($valid['timezone']);
            }
            $user->save();

            $user->categories()->createMany(Category::DEFAULTS);
            $user->fuelGrades()->createMany(FuelGrade::defaults());

            return $user;
        });
    }

    private function allowedEmailDomain(string $attribute, mixed $value, \Closure $fail): void
    {
        $domain = strtolower(substr(strrchr(is_string($value) ? $value : '', '@') ?: '', 1));

        if (in_array($domain, config()->array('honk.blocked_email_domains'), true)) {
            $fail(__('This email address cannot be used.'));
        }
    }
}
