<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class NotificationSettingsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['notify_mail' => ['boolean']];
    }

    /**
     * @return array<string, bool>
     */
    public function settings(): array
    {
        return ['notify_mail' => $this->boolean('notify_mail')];
    }
}
