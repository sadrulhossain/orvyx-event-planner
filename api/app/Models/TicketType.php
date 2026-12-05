<?php

namespace App\Models;

use App\Models\Concerns\HasSecondLanguage;
use App\Services\RegistrationService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A ticket category of an event. Price in BDT; 0 is a free ticket.
 *
 * @property Carbon|null $sales_start_at
 * @property Carbon|null $sales_end_at
 */
#[Fillable(['event_id', 'name', 'name_2nd', 'description', 'description_2nd', 'price', 'quantity', 'sales_start_at', 'sales_end_at', 'sort_order'])]
class TicketType extends Model
{
    use HasSecondLanguage;

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return HasMany<Registration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    /** Whether the sales window is open right now. */
    public function onSale(): bool
    {
        return ($this->sales_start_at === null || $this->sales_start_at->isPast())
            && ($this->sales_end_at === null || $this->sales_end_at->isFuture());
    }

    public function seatsTaken(): int
    {
        // Preloaded with withSum(... as seats_taken) on the public detail query.
        if (array_key_exists('seats_taken', $this->attributes)) {
            return (int) $this->attributes['seats_taken'];
        }

        return (int) $this->registrations()->whereIn('status', Registration::ACTIVE)->sum('quantity');
    }

    /** Tickets still free for this type, also bounded by what is left of the event capacity. */
    public function seatsLeft(): int
    {
        return max(0, min($this->quantity - $this->seatsTaken(), $this->event->seatsLeft()));
    }

    protected static function booted(): void
    {
        // More tickets of a type free seats for the waiting list.
        static::updated(function (TicketType $ticket): void {
            if ($ticket->wasChanged('quantity')) {
                app(RegistrationService::class)->promoteWaiting($ticket->event_id);
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2', 'quantity' => 'integer', 'sort_order' => 'integer',
            'sales_start_at' => 'datetime', 'sales_end_at' => 'datetime',
        ];
    }
}
