<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\DeleteAccount;
use App\Enums\UserRole;
use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\Category;
use App\Modules\Ledger\Models\Expense;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\FuelGrade;
use App\Modules\Vehicles\Models\Vehicle;
use App\Notifications\ResetPasswordQueued;
use App\Notifications\VerifyEmailQueued;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property bool $notify_mail
 * @property string $locale
 * @property string $timezone
 * @property string $currency
 * @property UserRole $role
 * @property CarbonImmutable|null $suspended_at
 * @property string|null $suspension_reason
 * @property int|null $storage_quota_bytes
 * @property CarbonImmutable|null $last_active_at
 * @property-read int|null $vehicles_count
 * @property-read int|string|null $storage_used
 * @property CarbonImmutable|null $terms_accepted_at
 * @property CarbonImmutable|null $invited_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'notify_mail'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
final class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, Prunable, TwoFactorAuthenticatable;

    /** @var array<string, bool|string> */
    protected $attributes = ['notify_mail' => false, 'locale' => 'en', 'role' => 'user', 'timezone' => 'Europe/Amsterdam', 'currency' => 'EUR'];

    public function preferredLocale(): string
    {
        return $this->locale;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailQueued);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordQueued($token));
    }

    /**
     * Accounts that never confirmed their address.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->whereNull('email_verified_at')->where('created_at', '<', now()->subDays(7));
    }

    public function pruning(): void
    {
        app(DeleteAccount::class)->handle($this);
    }

    /**
     * Adds vehicles_count and storage_used (bytes, pending uploads included), for the admin screens.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withUsage(Builder $query): void
    {
        $query->select('users.*')->withCount('vehicles')->addSelect([
            'storage_used' => Attachment::query()->selectRaw('coalesce(sum(size_bytes), 0)')
                ->whereColumn('attachments.user_id', 'users.id')
                ->whereIn('status', [AttachmentStatus::Pending, AttachmentStatus::Ready]),
        ]);
    }

    public const int REMINDER_HOUR = 19;

    /**
     * The user's wall clock. One place to change when users get their own timezone.
     */
    public function localNow(?CarbonImmutable $now = null): CarbonImmutable
    {
        return ($now ?? CarbonImmutable::now())->setTimezone($this->timezone);
    }

    public function today(): CarbonImmutable
    {
        return $this->localNow()->startOfDay();
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Invited by an admin and the link not used yet. */
    public function isInvited(): bool
    {
        return $this->invited_at !== null && $this->email_verified_at === null;
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** Admins always need two-factor authentication; everyone else only when the instance asks for it. */
    public function mustHaveTwoFactor(): bool
    {
        return $this->isAdmin() || config()->boolean('honk.require_two_factor');
    }

    public function storageQuotaBytes(): int
    {
        return $this->storage_quota_bytes ?? config()->integer('honk.limits.storage_bytes');
    }

    /** Pending uploads count with the size they announced, so parallel uploads cannot exceed the quota. */
    public function storageUsedBytes(): int
    {
        return (int) Attachment::query()->where('user_id', $this->id)
            ->whereIn('status', [AttachmentStatus::Pending, AttachmentStatus::Ready])->sum('size_bytes');
    }

    public function storageFreeBytes(): int
    {
        return max(0, $this->storageQuotaBytes() - $this->storageUsedBytes());
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    /**
     * @return HasMany<Expense, $this>
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @return HasMany<Vehicle, $this>
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<RecurringExpense, $this>
     */
    public function recurringExpenses(): HasMany
    {
        return $this->hasMany(RecurringExpense::class);
    }

    /**
     * @return HasMany<FuelGrade, $this>
     */
    public function fuelGrades(): HasMany
    {
        return $this->hasMany(FuelGrade::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
            'suspended_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'invited_at' => 'datetime',
            'last_active_at' => 'datetime',
            'notify_mail' => 'boolean',
        ];
    }
}
