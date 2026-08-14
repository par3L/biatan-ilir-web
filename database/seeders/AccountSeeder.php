<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\OfficialPosition;
use App\Enums\Role;
use App\Models\Family;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * demonstration accounts, one per role, so every screen can be reviewed.
 *
 * development only — production starts with a single administrator created by
 * an installer command. all demo accounts share the password `password`.
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        // a household in rt 002 for the primary demo citizen.
        $family = Family::factory()->create([
            'family_card_no' => '6405010203040001',
            'address' => 'Jalan Poros Biatan Ilir No. 12',
            'rt' => 'RT 002',
        ]);

        $resident = Resident::factory()->married()->create([
            'family_id' => $family->id,
            'nik' => '6405012501900001',
            'name' => 'Ahmad Ridwan',
            'birth_place' => 'Biatan Ilir',
            'birth_date' => '1990-01-25',
            'gender' => 'L',
            'religion' => 'Islam',
            'education' => 'SMA/SMK',
            'occupation' => 'Petani/Perkebunan',
            'marital_status' => 'Kawin',
            'address' => $family->address,
            'rt' => $family->rt,
        ]);

        $this->make('Ahmad Ridwan', 'warga@biatanilir.desa.id', Role::Citizen, extra: [
            'nik' => $resident->nik,
            'resident_id' => $resident->id,
        ]);

        /*
         * a second citizen still waiting for verification, so the "can draft but
         * cannot submit" rule is visible (br-05).
         *
         * she needs a register entry of her own. verification works by matching
         * the registrant's nik against the population register, so an account
         * seeded without one cannot be verified at all — an operator pressing
         * "Verifikasi" on the demo data only ever met the "nik not found"
         * refusal, and the successful path could not be shown.
         */
        $pendingResident = Resident::factory()->create([
            'nik' => '6405014403950002',
            'name' => 'Lestari Wulandari',
            'birth_place' => 'Biatan Ilir',
            'birth_date' => '1995-03-04',
            'gender' => 'P',
            'religion' => 'Islam',
            'education' => 'SMA/SMK',
            'occupation' => 'Mengurus Rumah Tangga',
            'marital_status' => 'Belum Kawin',
            'address' => 'Jalan Poros Biatan Ilir No. 30',
            'rt' => 'RT 003',
        ]);

        // deliberately not linked through `resident_id`: that link is what the
        // operator's verification creates, and pre-setting it here would skip
        // the very step this account exists to demonstrate.
        $this->make('Lestari Wulandari', 'warga-baru@biatanilir.desa.id', Role::Citizen, extra: [
            'nik' => $pendingResident->nik,
            'account_status' => AccountStatus::PendingVerification,
        ]);

        // a ketua rt overseeing the same rt (rt 002): their own
        // household plus every other resident registered to that rt.
        $rtFamily = Family::factory()->create([
            'family_card_no' => '6405010203040002',
            'address' => 'Jalan Poros Biatan Ilir No. 21',
            'rt' => 'RT 002',
        ]);

        $rtResident = Resident::factory()->married()->create([
            'family_id' => $rtFamily->id,
            'nik' => '6405011002800003',
            'name' => 'Sugeng Riyadi',
            'birth_place' => 'Berau',
            'birth_date' => '1980-02-10',
            'gender' => 'L',
            'religion' => 'Islam',
            'occupation' => 'Wiraswasta',
            'marital_status' => 'Kawin',
            'address' => $rtFamily->address,
            'rt' => $rtFamily->rt,
        ]);

        $this->make('Sugeng Riyadi', 'ketua-rt@biatanilir.desa.id', Role::Rt, 'Ketua RT 002', extra: [
            'nik' => $rtResident->nik,
            'resident_id' => $rtResident->id,
        ]);

        // staff, one per role. the two officials hold different signing offices
        // so per-position routing (sk-dom → sekretaris, others → kepala) is
        // visible on the dashboard.
        //
        // staff sign in with a username, not a nik, so these accounts carry no
        // nik at all: an office holder is not necessarily a resident of this
        // village, and leaving a nik on the row would be personal data the
        // system has no use for.
        $this->make('Wahyu Nugroho', 'publikasi@biatanilir.desa.id', Role::Publikasi, 'Staff Publikasi & Dokumentasi', [
            'username' => 'publikasi',
        ]);
        $this->make('Rusmiati', 'verifikasi@biatanilir.desa.id', Role::Verification, 'Kaur Pelayanan', [
            'username' => 'verifikasi',
        ]);
        $this->make('Sudirman', 'kepala-kampung@biatanilir.desa.id', Role::Official, 'Kepala Kampung Biatan Ilir', [
            'username' => 'kepala',
            'official_position' => OfficialPosition::VillageHead,
        ]);
        $this->make('Rahmawati', 'sekretaris-kampung@biatanilir.desa.id', Role::Official, 'Sekretaris Kampung Biatan Ilir', [
            'username' => 'sekretaris',
            'official_position' => OfficialPosition::VillageSecretary,
        ]);
        $this->make('Administrator SID', 'admin@biatanilir.desa.id', Role::SuperAdmin, 'Administrator Sistem', [
            'username' => 'admin',
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function make(string $name, string $email, Role $role, ?string $position = null, array $extra = []): User
    {
        $user = User::firstOrNew(['email' => $email]);

        $user->fill([
            'name' => $name,
            'role' => $role,
            'position' => $position,
            'account_status' => AccountStatus::Active,
            'phone' => '0812'.random_int(10000000, 99999999),
            ...$extra,
        ]);

        // fail loudly rather than seed an account nobody can sign in to. staff
        // need a username, warga need a nik; an earlier version filled in a
        // random nik here, which produced accounts whose credentials existed
        // but were unknowable.
        $identifier = $role->isStaff() ? $user->username : $user->nik;

        if ($identifier === null) {
            throw new RuntimeException(
                $role->isStaff()
                    ? "Demo staff account {$email} has no username to sign in with."
                    : "Demo citizen account {$email} has no nik to sign in with."
            );
        }

        $user->forceFill([
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
