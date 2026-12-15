<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
enum AttachmentKind: string
{
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Pdf = 'pdf';

    /** What the browser says the file is; only a hint, the stored file decides in the end. */
    public static function fromDeclaredType(?string $mime): self
    {
        return match (true) {
            $mime === 'application/pdf' => self::Pdf,
            str_starts_with((string) $mime, 'video/') => self::Video,
            str_starts_with((string) $mime, 'audio/') => self::Audio,
            default => self::Image,
        };
    }

    public function limitBytes(): int
    {
        return config()->integer("honk.limits.file_bytes.{$this->value}");
    }
}
