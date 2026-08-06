<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * a public aspiration or enquiry submitted from the contact page, with a
 * ticket number so the sender can be answered (srs f-02.4).
 *
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string $subject
 * @property string $message
 * @property string $ticket_no
 * @property string $status
 * @property string|null $reply
 * @property Carbon|null $replied_at
 */
#[Table('public_messages')]
#[Fillable(['name', 'email', 'phone', 'subject', 'message', 'ticket_no', 'ip'])]
class PublicMessage extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public static function generateTicketNo(): string
    {
        do {
            $candidate = sprintf('PSN-%s-%s', now()->format('ymd'), Str::upper(Str::random(4)));
        } while (self::where('ticket_no', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by_id');
    }
}
