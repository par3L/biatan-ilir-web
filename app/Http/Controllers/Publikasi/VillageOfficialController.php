<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\VillageOfficialRequest;
use App\Models\VillageOfficial;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * the editor behind the public /structure page (srs f-02.1, f-02.2).
 *
 * the leadership structure changes with every election and every reshuffle, and
 * until now it could only be changed by editing a seeder — which meant a
 * developer had to be involved in what is an ordinary office task. staff
 * publikasi and the super administrator maintain it here instead.
 *
 * two constraints shape the screen:
 *
 * - the structure is a tree with one root (the kepala kampung). the public page
 *   finds the root by looking for the officer with no supervisor, so the editor
 *   has to keep that true.
 * - only *office* contact details belong here. a personal number published on a
 *   public page would breach data minimisation (br-03), which is why the fields
 *   are named "kontak dinas" and the screen says so.
 */
class VillageOfficialController extends Controller
{
    private const PHOTO_DIRECTORY = 'officials';

    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): Response
    {
        $officials = VillageOfficial::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return Inertia::render('publikasi/Structure', [
            'officials' => $officials->map(fn (VillageOfficial $official): array => [
                'id' => $official->id,
                'name' => $official->name,
                'position' => $official->position,
                'supervisor_id' => $official->supervisor_id,
                'supervisor' => $officials->firstWhere('id', $official->supervisor_id)?->name,
                'photo' => $official->photo,
                'main_duties' => $official->main_duties,
                'term' => $official->term,
                'office_contact' => $official->office_contact,
                'office_email' => $official->office_email,
                'active' => $official->active,
                'sort_order' => $official->sort_order,
            ])->all(),
            // the supervisor picker: everybody is a candidate, and the client
            // removes the row being edited. the server re-checks anyway.
            'candidates' => $officials->map(fn (VillageOfficial $official): array => [
                'id' => $official->id,
                'label' => "{$official->name} — {$official->position}",
            ])->all(),
        ]);
    }

    public function store(VillageOfficialRequest $request): RedirectResponse
    {
        $official = new VillageOfficial($this->attributes($request));
        $official->photo = $this->storePhoto($request->file('photo'));
        $official->save();

        $this->audit->log('official.create', $official, "Perangkat kampung \"{$official->name}\" ({$official->position}) ditambahkan.");
        $this->toast('Perangkat kampung ditambahkan.');

        return to_route('publikasi.officials.index');
    }

    public function update(VillageOfficialRequest $request, VillageOfficial $official): RedirectResponse
    {
        $old = $official->only(['name', 'position', 'supervisor_id', 'active', 'sort_order']);

        $official->fill($this->attributes($request));

        if ($request->boolean('remove_photo') || $request->hasFile('photo')) {
            $this->deletePhoto($official->photo);
            $official->photo = $this->storePhoto($request->file('photo'));
        }

        $official->save();

        $this->audit->log(
            action: 'official.update',
            entity: $official,
            description: "Perangkat kampung \"{$official->name}\" diperbarui.",
            oldValues: $old,
            newValues: $official->only(['name', 'position', 'supervisor_id', 'active', 'sort_order']),
        );

        $this->toast('Perubahan tersimpan.');

        return to_route('publikasi.officials.index');
    }

    /**
     * remove an officer, keeping the tree connected.
     *
     * the foreign key would null out the subordinates' `supervisor_id`, which
     * on the public page means "this person is the head of the village" — so a
     * deleted kaur would silently promote their staff to the top of the chart.
     * the subordinates are re-parented to the departing officer's own
     * supervisor instead, which is what actually happens in an office.
     */
    public function destroy(VillageOfficial $official): RedirectResponse
    {
        $name = $official->name;

        DB::transaction(function () use ($official): void {
            VillageOfficial::query()
                ->where('supervisor_id', $official->id)
                ->update(['supervisor_id' => $official->supervisor_id]);

            $official->delete();
        });

        $this->deletePhoto($official->photo);

        $this->audit->log('official.delete', description: "Perangkat kampung \"{$name}\" dihapus dari struktur.");
        $this->toast('Perangkat kampung dihapus.', 'info');

        return to_route('publikasi.officials.index');
    }

    /**
     * show or hide an officer on the public page without deleting the record
     * — a post is often vacant for a while between appointments.
     */
    public function toggle(VillageOfficial $official): RedirectResponse
    {
        $official->forceFill(['active' => ! $official->active])->save();

        $this->audit->log(
            $official->active ? 'official.publish' : 'official.unpublish',
            $official,
            $official->active
                ? "Perangkat \"{$official->name}\" ditampilkan pada halaman struktur."
                : "Perangkat \"{$official->name}\" disembunyikan dari halaman struktur.",
        );

        $this->toast($official->active ? 'Ditampilkan pada halaman struktur.' : 'Disembunyikan dari halaman struktur.', 'info');

        return back();
    }

    /**
     * persist a new display order in one pass.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order' => ['required', 'array', 'max:200'],
            'order.*' => ['integer', 'exists:village_officials,id'],
        ]);

        DB::transaction(function () use ($data): void {
            foreach (array_values($data['order']) as $position => $id) {
                VillageOfficial::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        });

        $this->audit->log('official.reorder', description: 'Urutan struktur perangkat kampung diubah.');
        $this->toast('Urutan tersimpan.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(VillageOfficialRequest $request): array
    {
        $data = $request->validated();

        return [
            'name' => $data['name'],
            'position' => $data['position'],
            'supervisor_id' => $data['supervisor_id'] ?? null,
            'main_duties' => $data['main_duties'] ?? null,
            'term' => $data['term'] ?? null,
            'office_contact' => $data['office_contact'] ?? null,
            'office_email' => $data['office_email'] ?? null,
            'active' => $request->boolean('active'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    private function storePhoto(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        $path = $file->store(self::PHOTO_DIRECTORY, 'public');

        return $path === false ? null : Storage::disk('public')->url($path);
    }

    /**
     * remove a photo we stored. a url pointing anywhere else is left alone —
     * it was not ours to delete.
     */
    private function deletePhoto(?string $url): void
    {
        if ($url === null || ! str_contains($url, '/storage/'.self::PHOTO_DIRECTORY.'/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($url, '/storage/'));
    }
}
