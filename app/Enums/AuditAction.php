<?php

declare(strict_types=1);

namespace App\Enums;

enum AuditAction: string
{
    case UserInvited = 'user.invited';
    case UserSuspended = 'user.suspended';
    case UserUnsuspended = 'user.unsuspended';
    case UserDeleted = 'user.deleted';
    case UserPromoted = 'user.promoted';
    case UserDemoted = 'user.demoted';
    case QuotaChanged = 'user.quota_changed';
    case VerificationResent = 'user.verification_resent';

    public function label(): string
    {
        return match ($this) {
            self::UserInvited => __('Invited'),
            self::UserSuspended => __('Suspended'),
            self::UserUnsuspended => __('Unsuspended'),
            self::UserDeleted => __('Deleted'),
            self::UserPromoted => __('Made admin'),
            self::UserDemoted => __('Admin role removed'),
            self::QuotaChanged => __('Storage quota changed'),
            self::VerificationResent => __('Verification email resent'),
        };
    }
}
