<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Resident;
use App\Models\User;
use App\Rules\NikNotRegistered;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Validate and create a newly registered citizen account (SRS F-03.1).
     *
     * The account is created in `pending_verification`: it may hold drafts but
     * cannot submit anything until an operator has matched the registrant
     * against the population register (F-03.3, BR-05).
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'nik' => ['required', 'string', 'digits:16', new NikNotRegistered],
            'phone' => ['required', 'string', 'regex:/^0[0-9]{8,13}$/'],
            'id_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'consent' => ['accepted'],
        ], [
            'nik.digits' => 'NIK harus terdiri dari 16 angka.',
            'phone.regex' => 'Nomor ponsel diawali 0 dan terdiri dari 9–14 angka.',
            'consent.accepted' => 'Anda perlu menyetujui kebijakan privasi untuk mendaftar.',
        ])->validate();

        $nik = (string) $input['nik'];

        // Identity documents are never web-accessible: the private disk sits
        // outside the document root and is only served through an authorised
        // controller.
        $idCard = ($input['id_card'] ?? null) instanceof UploadedFile
            ? $input['id_card']->store('id-cards', 'local')
            : null;

        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'nik' => $nik,
            'phone' => $input['phone'],
            'role' => Role::Citizen,
            'account_status' => AccountStatus::PendingVerification,
            'id_card_path' => $idCard === false ? null : $idCard,
            // Link to the register when the NIK is already known, so the
            // operator only has to confirm rather than search.
            'resident_id' => Resident::query()->nik($nik)->value('id'),
        ]);

        $this->audit->log(
            action: 'account.register',
            entity: $user,
            description: 'Pendaftaran akun warga menunggu verifikasi operator.',
        );

        return $user;
    }
}
