<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\SubmissionChannel;
use App\Models\LetterType;
use App\Models\Resident;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflow;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * walks demo requests through the real workflow so every dashboard screen has
 * representative data — including one letter that is actually issued, with a
 * working number and qr token.
 */
class SubmissionDemoSeeder extends Seeder
{
    public function __construct(private readonly SubmissionWorkflow $workflow) {}

    public function run(): void
    {
        $citizen = User::where('email', 'warga@biatanilir.desa.id')->firstOrFail();
        $operator = User::where('role', Role::Verification->value)->firstOrFail();

        $domicile = LetterType::where('code', 'SK-DOM')->firstOrFail();
        $business = LetterType::where('code', 'SK-USA')->firstOrFail();
        $poverty = LetterType::where('code', 'SK-TM')->firstOrFail();
        $skck = LetterType::where('code', 'SP-SKCK')->firstOrFail();

        // 1. issued end to end — gives the archive, the printable letter and
        //    the public qr verification page something real to show.
        Auth::login($citizen);
        $issued = $this->make($citizen, $domicile, [
            'residence_since' => 'tahun 2011',
        ], 'melengkapi berkas pendaftaran sekolah anak');
        $this->workflow->submit($issued, $citizen);

        Auth::login($operator);
        $this->workflow->startVerification($issued, $operator);
        $this->workflow->forwardToValidator($issued, $operator, 'Berkas lengkap dan sesuai dengan data kependudukan.');

        // sign with the official who actually holds the office the request was
        // routed to (sk-dom is delegated to the sekretaris kampung).
        $issued->refresh();
        $signer = User::where('role', Role::Official->value)
            ->where('official_position', $issued->assigned_position?->value)
            ->firstOrFail();
        Auth::login($signer);
        $this->workflow->approveAndSign($issued, $signer);

        // 2. waiting for signature.
        Auth::login($citizen);
        $awaiting = $this->make($citizen, $business, [
            'business_name' => 'Warung Sembako Berkah',
            'business_type' => 'Perdagangan',
            'business_address' => 'Jalan Poros Biatan Ilir No. 12, RT 02',
            'established_year' => '2019',
        ], 'pengajuan kredit usaha rakyat di bank');
        $this->workflow->submit($awaiting, $citizen);

        Auth::login($operator);
        $this->workflow->startVerification($awaiting, $operator);
        $this->workflow->forwardToValidator($awaiting, $operator);

        // 3. sent back to the citizen for a fix.
        Auth::login($citizen);
        $revision = $this->make($citizen, $poverty, [
            'dependents' => '3',
            'income' => 'Di bawah Rp 1.000.000',
        ], 'permohonan keringanan biaya pendidikan');
        $this->workflow->submit($revision, $citizen);

        Auth::login($operator);
        $this->workflow->startVerification($revision, $operator);
        $this->workflow->requestRevision(
            $revision,
            $operator,
            'Foto Kartu Keluarga yang diunggah buram sehingga nomor KK tidak terbaca. Mohon unggah ulang dengan pencahayaan yang cukup.',
        );

        // 4. fresh in the operator queue.
        Auth::login($citizen);
        $fresh = $this->make($citizen, $skck, [], 'melamar pekerjaan');
        $this->workflow->submit($fresh, $citizen);

        // 5. an unsent draft.
        $this->make($citizen, $domicile, ['residence_since' => 'tahun 2011'], 'keperluan administrasi bank');

        Auth::logout();
    }

    /**
     * @param  array<string, string>  $formData
     */
    private function make(User $applicant, LetterType $type, array $formData, string $purpose): Submission
    {
        $submission = Submission::create([
            'applicant_id' => $applicant->id,
            'resident_id' => $applicant->resident_id ?? Resident::query()->nik((string) $applicant->nik)->value('id'),
            'letter_type_id' => $type->id,
            'form_data' => $formData,
            'purpose' => $purpose,
            'channel' => SubmissionChannel::Online,
        ]);

        // stand-in attachments so the required-documents checklist is complete
        // and the request can move through the workflow.
        foreach ($type->requirements as $requirement) {
            $submission->attachments()->create([
                'requirement_id' => $requirement->id,
                'original_name' => str($requirement->name)->slug().'.jpg',
                'path' => 'attachments/sample/'.str($requirement->name)->slug().'.jpg',
                'disk' => 'local',
                'mime_type' => 'image/jpeg',
                'size' => random_int(180_000, 900_000),
                'uploaded_by_id' => $applicant->id,
            ]);
        }

        return $submission->load('letterType.requirements', 'attachments');
    }
}
