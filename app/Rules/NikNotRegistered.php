<?php

declare(strict_types=1);

namespace App\Rules;

use App\Concerns\HasBlindIndex;
use App\Models\User;
use App\Support\PersonalData;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Uniqueness for an encrypted identifier (SRS BR-04).
 *
 * An encrypted column cannot back a `unique` rule, because the same number
 * encrypts to different ciphertext every time. Uniqueness is therefore checked
 * against the blind index rather than the ciphertext.
 *
 * @see HasBlindIndex
 */
final class NikNotRegistered implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model  a model with a `nik_hash` blind index
     */
    public function __construct(
        private readonly string $model = User::class,
        private readonly ?int $exceptId = null,
        private readonly ?string $message = null,
    ) {}

    /**
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        // Matched through the blind index rather than the `nik` scope, so the
        // rule works on any model carrying a `nik_hash` column without PHPStan
        // needing to know each model's scopes.
        $exists = $this->model::query()
            ->where('nik_hash', PersonalData::index($value))
            ->when($this->exceptId !== null, fn ($query) => $query->whereKeyNot($this->exceptId))
            ->exists();

        if ($exists) {
            $fail($this->message ?? 'NIK ini sudah terdaftar. Satu NIK hanya dapat memiliki satu akun.');
        }
    }
}
