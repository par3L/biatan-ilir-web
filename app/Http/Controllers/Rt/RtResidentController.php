<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Resident;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * a ketua rt's read-only view of their own rt (srs §3.1 — rt scope).
 *
 * the scope is derived from the leader's own register entry — their hamlet and
 * rt number — never from a request parameter, so a leader can only ever see
 * their own rt. nik stays masked here: a ketua rt sees who lives in the rt and
 * their household, not the full confidential identifiers the office holds.
 */
class RtResidentController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(Request $request): Response
    {
        $leader = $request->user()->loadMissing('resident');
        $resident = $leader->resident;

        // a leader with no register entry, or one without an rt, has no scope.
        // the page renders a clear notice instead of an empty table.
        if ($resident === null || $resident->rt === null || $resident->rt === '') {
            return Inertia::render('rt/Residents', [
                'ready' => false,
                'area' => null,
                'summary' => null,
                'residents' => null,
            ]);
        }

        $hamlet = $resident->hamlet;
        $rt = $resident->rt;

        $residents = $this->scoped($hamlet, $rt)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Resident $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'nik' => $r->maskedNik(),
                'gender' => $r->gender,
                'age' => $r->age(),
                'occupation' => $r->occupation,
                'family_relationship' => $r->family_relationship,
                'family_card_no' => $r->family?->maskedFamilyCardNo(),
            ]);

        return Inertia::render('rt/Residents', [
            'ready' => true,
            'area' => trim("{$rt} {$hamlet}"),
            'summary' => $this->summary($hamlet, $rt),
            'residents' => $residents,
        ]);
    }

    public function show(Request $request, Resident $resident): Response
    {
        $leader = $request->user()->loadMissing('resident');
        $scope = $leader->resident;

        // the resident must fall inside the leader's own rt, or it is a 404 —
        // not a 403, so the existence of out-of-scope records is not leaked.
        abort_if(
            $scope === null
                || $resident->hamlet !== $scope->hamlet
                || $resident->rt !== $scope->rt,
            404,
        );

        $resident->loadMissing('family.members');

        $this->audit->logDataAccess(
            $resident,
            "Ketua RT membuka profil warga {$resident->name} di {$resident->rt} {$resident->hamlet}.",
        );

        return Inertia::render('rt/ResidentDetail', [
            'resident' => [
                'name' => $resident->name,
                'nik' => $resident->maskedNik(),
                'birth_place' => $resident->birth_place,
                'birth_date' => $resident->birth_date?->translatedFormat('d F Y'),
                'age' => $resident->age(),
                'gender' => $resident->gender === 'L' ? 'Laki-laki' : ($resident->gender === 'P' ? 'Perempuan' : '-'),
                'religion' => $resident->religion,
                'education' => $resident->education,
                'occupation' => $resident->occupation,
                'marital_status' => $resident->marital_status,
                'family_relationship' => $resident->family_relationship,
                'address' => trim("{$resident->address}, {$resident->rt}, {$resident->hamlet}", ', '),
                'family_card_no' => $resident->family?->maskedFamilyCardNo(),
                'household' => $resident->family?->members
                    ->map(fn (Resident $member): array => [
                        'name' => $member->name,
                        'relationship' => $member->family_relationship,
                        'age' => $member->age(),
                    ])
                    ->values(),
            ],
        ]);
    }

    /**
     * base query for every resident living in the given rt.
     *
     * @return Builder<Resident>
     */
    private function scoped(?string $hamlet, string $rt): Builder
    {
        return Resident::query()
            ->with('family:id,family_card_no')
            ->where('rt', $rt)
            ->where('hamlet', $hamlet);
    }

    /**
     * head-count figures for the rt dashboard cards.
     *
     * @return array<string, int>
     */
    private function summary(?string $hamlet, string $rt): array
    {
        $residents = (clone $this->scoped($hamlet, $rt));

        return [
            'residents' => (clone $residents)->count(),
            'families' => Family::query()->where('rt', $rt)->where('hamlet', $hamlet)->count(),
            'male' => (clone $residents)->where('gender', 'L')->count(),
            'female' => (clone $residents)->where('gender', 'P')->count(),
        ];
    }
}
