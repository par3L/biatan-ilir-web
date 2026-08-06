<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publikasi;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * editing of the village's front-page copy by staff publikasi (srs f-01.1).
 *
 * these are the narrative texts a citizen reads on the public portal — the
 * welcome greeting, history, vision & mission, demographics — plus the office
 * contact details. edits are merged into the existing settings so unrelated
 * keys (map coordinates, letter-number pattern, social links) are never lost.
 */
class VillageProfileController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function edit(): Response
    {
        $profile = Setting::get('village_profile');
        $identity = Setting::get('village_identity');

        return Inertia::render('publikasi/VillageProfile', [
            'profile' => [
                'head_greeting' => $profile['head_greeting'] ?? '',
                'history' => $profile['history'] ?? '',
                'vision' => $profile['vision'] ?? '',
                'mission' => array_values((array) ($profile['mission'] ?? [])),
                'demographics' => $profile['demographics'] ?? '',
            ],
            'identity' => [
                'office_address' => $identity['office_address'] ?? '',
                'phone' => $identity['phone'] ?? '',
                'email' => $identity['email'] ?? '',
                'service_hours' => array_values((array) ($identity['service_hours'] ?? [])),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'profile.head_greeting' => ['nullable', 'string', 'max:1500'],
            'profile.history' => ['nullable', 'string', 'max:8000'],
            'profile.vision' => ['nullable', 'string', 'max:1500'],
            'profile.mission' => ['array'],
            'profile.mission.*' => ['required', 'string', 'max:500'],
            'profile.demographics' => ['nullable', 'string', 'max:8000'],
            'identity.office_address' => ['nullable', 'string', 'max:500'],
            'identity.phone' => ['nullable', 'string', 'max:50'],
            'identity.email' => ['nullable', 'email', 'max:120'],
            'identity.service_hours' => ['array'],
            'identity.service_hours.*.day' => ['required', 'string', 'max:120'],
            'identity.service_hours.*.hours' => ['required', 'string', 'max:120'],
        ]);

        // merge over the current values so keys not shown on this form survive.
        Setting::set('village_profile', [
            ...Setting::get('village_profile'),
            'head_greeting' => $data['profile']['head_greeting'] ?? '',
            'history' => $data['profile']['history'] ?? '',
            'vision' => $data['profile']['vision'] ?? '',
            'mission' => array_values($data['profile']['mission'] ?? []),
            'demographics' => $data['profile']['demographics'] ?? '',
        ]);

        Setting::set('village_identity', [
            ...Setting::get('village_identity'),
            'office_address' => $data['identity']['office_address'] ?? '',
            'phone' => $data['identity']['phone'] ?? '',
            'email' => $data['identity']['email'] ?? '',
            'service_hours' => array_values($data['identity']['service_hours'] ?? []),
        ]);

        $this->audit->log('settings.update', description: 'Profil dan identitas kampung diperbarui oleh Staff Publikasi.');
        $this->toast('Profil kampung diperbarui.');

        return back();
    }
}
