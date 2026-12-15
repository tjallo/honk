<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

use App\Modules\Vehicles\Enums\AttachmentKind;

/**
 * Recognises the allowed file formats from their first bytes.
 */
final class FileType
{
    private function __construct(
        public readonly string $mimeType,
        public readonly AttachmentKind $kind,
    ) {}

    public static function sniff(string $head, string $declaredType = ''): ?self
    {
        $mimeType = self::mimeType($head);

        // An MP4 container looks the same whether or not it holds video.
        if ($mimeType === 'video/mp4' && str_starts_with($declaredType, 'audio/')) {
            $mimeType = 'audio/mp4';
        }

        if ($mimeType === null) {
            return null;
        }

        $kind = $mimeType === 'application/pdf' ? AttachmentKind::Pdf : AttachmentKind::from(explode('/', $mimeType)[0]);

        return new self($mimeType, $kind);
    }

    private static function mimeType(string $head): ?string
    {
        return match (true) {
            str_starts_with($head, '%PDF-') => 'application/pdf',
            str_starts_with($head, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($head, "\x89PNG\r\n\x1A\n") => 'image/png',
            str_starts_with($head, 'GIF87a'), str_starts_with($head, 'GIF89a') => 'image/gif',
            str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP' => 'image/webp',
            str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WAVE' => 'audio/wav',
            substr($head, 4, 4) === 'ftyp' => self::isoMedia($head),
            // QuickTime files from before the ftyp box.
            in_array(substr($head, 4, 4), ['moov', 'mdat', 'wide'], true) => 'video/quicktime',
            str_starts_with($head, "\x1A\x45\xDF\xA3") && str_contains(substr($head, 0, 64), 'webm') => 'video/webm',
            str_starts_with($head, 'OggS') => 'audio/ogg',
            str_starts_with($head, 'fLaC') => 'audio/flac',
            str_starts_with($head, 'ID3') => 'audio/mpeg',
            in_array(substr($head, 0, 2), ["\xFF\xFB", "\xFF\xFA", "\xFF\xF3", "\xFF\xF2"], true) => 'audio/mpeg',
            in_array(substr($head, 0, 2), ["\xFF\xF1", "\xFF\xF9"], true) => 'audio/aac',
            default => null,
        };
    }

    private static function isoMedia(string $head): ?string
    {
        $unpacked = unpack('N', substr($head, 0, 4));
        $size = is_array($unpacked) && is_int($unpacked[1]) ? $unpacked[1] : 0;
        // Major brand, minor version, then the compatible brands.
        $brands = str_split(substr($head, 8, max(4, min($size, 256) - 8)), 4);
        $major = $brands[0];

        return match (true) {
            in_array('avif', $brands, true), in_array('avis', $brands, true) => 'image/avif',
            in_array($major, ['heic', 'heix', 'hevc', 'heim', 'heis'], true) => 'image/heic',
            in_array($major, ['mif1', 'msf1'], true) => 'image/heif',
            $major === 'qt  ' => 'video/quicktime',
            in_array($major, ['M4A ', 'M4B '], true) => 'audio/mp4',
            in_array($major, ['isom', 'iso2', 'iso4', 'iso5', 'iso6', 'mp41', 'mp42', 'avc1', 'M4V ', 'dash', 'MSNV'], true) => 'video/mp4',
            default => null,
        };
    }
}
