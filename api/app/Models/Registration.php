<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A registration for tickets of one event. Private data: never observed by the content webhook.
 *
 * @property Carbon|null $checked_in_at
 */
#[Fillable(['event_id', 'ticket_type_id', 'reference_code', 'name', 'phone', 'email', 'quantity', 'status', 'locale', 'checked_in_at', 'reminded_at'])]
class Registration extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const CANCELLED = 'cancelled';

    public const WAITING = 'waiting';

    public const STATUSES = [self::PENDING, self::CONFIRMED, self::CANCELLED, self::WAITING];

    /** Statuses that hold seats (a waiting registration holds none). */
    public const ACTIVE = [self::PENDING, self::CONFIRMED];

    /** Letters and digits without look-alikes (no 0/O, 1/I). */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return BelongsTo<TicketType, $this> */
    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class);
    }

    /** A unique code such as `EV-7KQ3M9XP`. */
    public static function newReferenceCode(): string
    {
        do {
            $code = 'EV-';

            for ($i = 0; $i < 8; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (self::query()->where('reference_code', $code)->exists());

        return $code;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'checked_in_at' => 'datetime', 'reminded_at' => 'datetime'];
    }
}
