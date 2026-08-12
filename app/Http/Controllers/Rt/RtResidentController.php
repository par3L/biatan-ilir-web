<?php

declare(strict_types=1);

namespace App\Http\Controllers\Rt;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\Resident;
use App\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * a ketua rt's read-only view of their own rt (srs §3.1 — rt scope).
 *
 * the scope is derived from the leader's own register entry — their rt number —
 * never from a request parameter, so a leader can only ever see their own rt.
 * the village has no dusun, so the rt number identifies the area on its own.
 *
 * nik stays masked here: a ketua rt sees who lives in the rt and their
 * household, not the full confidential identifiers the office holds.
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

        $rt = $resident->rt;

        return Inertia::render('rt/Residents', [
            'ready' => true,
            'area' => $rt,
            'summary' => $this->summary($rt),
            /*
         * deferred: this list is the expensive part of the screen, while the
         * filters and counters around it are cheap. inertia renders the shell
         * first and fetches this on its own straight after, which is what gives
         * the list its skeleton — on first load and on every page or filter
         * change alike. the query lives in a closure so it only runs for that
         * follow-up request.
         */
            'residents' => Inertia::defer(fn () => $this->residentPage($rt)),
        ]);
    }

    public function show(Request $request, Resident $resident): Response
    {
        $leader = $request->user()->loadMissing('resident');
        $scope = $leader->resident;

        // the resident must fall inside the leader's own rt, or it is a 404 —
        // not a 403, so the existence of out-of-scope records is not leaked.
        abort_if(
            $scope === null || $resident->rt !== $scope->rt,
            404,
        );

        $resident->loadMissing('family.members');

        $this->audit->logDataAccess(
            $resident,
            "Ketua RT membuka profil warga {$resident->name} di {$resident->rt}.",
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
                'address' => trim("{$resident->address}, {$resident->rt}", ', '),
                'family_card_no' => $resident->family?->maskedFamilyCardNo(),
                'household' => $resident->family?->members
                    ->map(fn (Resident $member): array => [
                        'name' => $member->name,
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
    private function scoped(string $rt): Builder
    {
        return Resident::query()
            ->with('family:id,family_card_no')
            ->where('rt', $rt);
    }

    /**
     * head-count figures for the rt dashboard cards.
     *
     * @return array<string, int>
     */
    private function summary(string $rt): array
    {
        $residents = (clone $this->scoped($rt));

        return [
            'residents' => (clone $residents)->count(),
            'families' => Family::query()->where('rt', $rt)->count(),
            'male' => (clone $residents)->where('gender', 'L')->count(),
            'female' => (clone $residents)->where('gender', 'P')->count(),
        ];
    }

    /**
     * one page of the rt's residents, already presented for the table.
     *
     * a method rather than an inline closure so the return type can be written
     * down: the paginator's value template is invariant, and `through()` swaps
     * each model for an array, so without a declared type phpstan cannot accept
     * the closure's own inferred shape.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function residentPage(string $rt)
    {
        return $this->scoped($rt)
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through($this->presentResidentRow(...));
    }

    /**
     * present a resident for the table.
     *
     * @return array<string, mixed>
     */
    private function presentResidentRow(Resident $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'nik' => $r->maskedNik(),
            'gender' => $r->gender,
            'age' => $r->age(),
            'occupation' => $r->occupation,
            'family_card_no' => $r->family?->maskedFamilyCardNo(),
        ];
    }
}
