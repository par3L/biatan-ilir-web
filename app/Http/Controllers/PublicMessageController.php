<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\PublicMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * public aspiration form (srs f-02.4).
 */
class PublicMessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:20', 'max:2000'],
            // honeypot: a real person leaves this hidden field empty.
            'website' => ['prohibited'],
        ], [
            'message.min' => 'Tuliskan pesan Anda minimal 20 karakter agar kami dapat menindaklanjuti.',
            'website.prohibited' => 'Pengiriman ditolak.',
        ]);

        $message = PublicMessage::create([
            ...$data,
            'ticket_no' => PublicMessage::generateTicketNo(),
            'ip' => $request->ip(),
        ]);

        $this->toast("Pesan Anda terkirim. Simpan nomor tiket {$message->ticket_no} untuk menanyakan tindak lanjutnya.");

        return back();
    }
}
