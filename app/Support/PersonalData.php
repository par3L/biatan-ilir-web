<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * helpers for handling confidential identifiers (srs nf-09, f-06.10, br-05).
 *
 * nik and kk numbers are encrypted at rest, so they cannot be queried
 * directly. {@see self::index()} produces a deterministic blind index that
 * carries the uniqueness constraint and supports exact-match lookup.
 */
final class PersonalData
{
    private const BULLET = '•';

    /**
     * deterministic keyed hash used as a blind index for an identifier.
     */
    public static function index(string $value): string
    {
        return hash_hmac('sha256', self::normalize($value), (string) config('app.key'));
    }

    /**
     * strip formatting so that "6405 1234 5678 9012" and "6405123456789012"
     * resolve to the same index.
     */
    public static function normalize(string $value): string
    {
        return preg_replace('/\D/', '', $value) ?? '';
    }

    /**
     * partially mask a 16-digit identifier for list views: `6405••••••••1234`.
     *
     * the full number is shown only on a detail page, and reading it is
     * recorded in the audit trail.
     */
    public static function maskNik(?string $nik): string
    {
        if ($nik === null || $nik === '') {
            return '—';
        }

        $clean = self::normalize($nik);

        if (mb_strlen($clean) < 8) {
            return str_repeat(self::BULLET, mb_strlen($clean));
        }

        return mb_substr($clean, 0, 4)
            .str_repeat(self::BULLET, mb_strlen($clean) - 8)
            .mb_substr($clean, -4);
    }

    /**
     * mask a person's name for the public letter-verification page, which must
     * confirm a letter is genuine without disclosing who it belongs to
     * (srs f-04.13).
     */
    public static function maskName(?string $name): string
    {
        if ($name === null || trim($name) === '') {
            return '—';
        }

        $parts = preg_split('/\s+/', trim($name)) ?: [];

        return implode(' ', array_map(function (string $word): string {
            $length = mb_strlen($word);

            if ($length <= 2) {
                return $word;
            }

            return mb_substr($word, 0, 2).str_repeat(self::BULLET, min($length - 2, 5));
        }, $parts));
    }

    /**
     * random, unguessable token backing a letter's public qr code.
     */
    public static function qrToken(): string
    {
        return (string) Str::random(48);
    }
}
