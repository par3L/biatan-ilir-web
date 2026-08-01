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

/**
 * Demonstration accounts, one per role, so every screen can be reviewed.
 *
 * Development only — production starts with a single administrator created by
 * an installer command. All demo accounts share the password `password`.
 */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        // A household in RT 02 for the primary demo citizen.
        $family = Family::factory()->create([
            'family_card_no' => '6405010203040001',
            'address' => 'Jalan Poros Biatan Ilir No. 12',
            'hamlet' => 'Dusun Ilir Jaya',
            'rt' => 'RT 02',
        ]);

        $resident = Resident::factory()->head()->create([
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
            'hamlet' => $family->hamlet,
            'rt' => $family->rt,
        ]);

        $this->make('Ahmad Ridwan', 'warga@biatanilir.desa.id', Role::Citizen, extra: [
            'nik' => $resident->nik,
            'resident_id' => $resident->id,
        ]);

        // A second citizen still waiting for verification, so the "can draft but
        // cannot submit" rule is visible (BR-05).
        $this->make('Lestari Wulandari', 'warga-baru@biatanilir.desa.id', Role::Citizen, extra: [
            'nik' => '6405014403950002',
            'account_status' => AccountStatus::PendingVerification,
        ]);

        // A Ketua RT overseeing the same RT (RT 02, Dusun Ilir Jaya): their own
        // household plus every other resident registered to that RT.
        $rtFamily = Family::factory()->create([
            'family_card_no' => '6405010203040002',
            'address' => 'Jalan Poros Biatan Ilir No. 21',
            'hamlet' => 'Dusun Ilir Jaya',
            'rt' => 'RT 02',
        ]);

        $rtResident = Resident::factory()->head()->create([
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
            'hamlet' => $rtFamily->hamlet,
            'rt' => $rtFamily->rt,
        ]);

        $this->make('Sugeng Riyadi', 'ketua-rt@biatanilir.desa.id', Role::Rt, 'Ketua RT 02', extra: [
            'nik' => $rtResident->nik,
            'resident_id' => $rtResident->id,
        ]);

        // Staff, one per role. The two officials hold different signing offices
        // so per-position routing (SK-DOM → Sekretaris, others → Kepala) is
        // visible on the dashboard.
        $this->make('Wahyu Nugroho', 'publikasi@biatanilir.desa.id', Role::Publikasi, 'Staff Publikasi & Dokumentasi');
        $this->make('Rusmiati', 'verifikasi@biatanilir.desa.id', Role::Verification, 'Kaur Pelayanan');
        $this->make('Sudirman', 'kepala-desa@biatanilir.desa.id', Role::Official, 'Kepala Desa Biatan Ilir', [
            'official_position' => OfficialPosition::VillageHead,
        ]);
        $this->make('Rahmawati', 'sekretaris-desa@biatanilir.desa.id', Role::Official, 'Sekretaris Desa Biatan Ilir', [
            'official_position' => OfficialPosition::VillageSecretary,
        ]);
        $this->make('Administrator SID', 'admin@biatanilir.desa.id', Role::SuperAdmin, 'Administrator Sistem');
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

        $user->forceFill([
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
            'nik' => $user->nik ?? '6405'.random_int(100000000000, 999999999999),
        ])->save();

        return $user;
    }
}
