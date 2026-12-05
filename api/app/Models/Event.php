<?php

namespace App\Models;

use App\Models\Concerns\HasSecondLanguage;
use App\Services\HtmlSanitizer;
use App\Services\RegistrationService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An event. `description` holds rich-text HTML, sanitised on every write (see HtmlSanitizer).
 *
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 */
#[Fillable([
    'event_type_id', 'title', 'title_2nd', 'slug', 'summary', 'summary_2nd', 'description', 'description_2nd',
    'starts_at', 'ends_at', 'venue_name', 'venue_name_2nd', 'venue_address', 'venue_address_2nd', 'venue_map_url',
    'capacity', 'image', 'status',
])]
class Event extends Model
{
    use HasSecondLanguage;

    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    public const CLOSED = 'closed';

    public const STATUSES = [self::DRAFT, self::PUBLISHED, self::CLOSED];

    /** @return BelongsTo<EventType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(EventType::class, 'event_type_id');
    }

    /** @return HasMany<EventSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(EventSession::class)->orderBy('starts_at')->orderBy('id');
    }

    /** @return HasMany<Speaker, $this> */
    public function speakers(): HasMany
    {
        return $this->hasMany(Speaker::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<TicketType, $this> */
    public function ticketTypes(): HasMany
    {
        return $this->hasMany(TicketType::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<GalleryItem, $this> */
    public function gallery(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->where('is_visible', true)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<Registration, $this> */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Events the public may see: published, or closed (shown, but not open for registration).
     *
     * @param  Builder<Event>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->whereIn('status', [self::PUBLISHED, self::CLOSED]);
    }

    /** Seats held by pending and confirmed registrations (cancelled ones free their seats). */
    public function seatsTaken(): int
    {
        // Lists preload the sum with withSum(... as seats_taken) to avoid one query per event.
        if (array_key_exists('seats_taken', $this->attributes)) {
            return (int) $this->attributes['seats_taken'];
        }

        return (int) $this->registrations()->whereIn('status', Registration::ACTIVE)->sum('quantity');
    }

    /** Seats still free: the smaller of the event capacity and what is left in total. */
    public function seatsLeft(): int
    {
        return max(0, $this->capacity - $this->seatsTaken());
    }

    protected static function booted(): void
    {
        // A bigger capacity frees seats for the waiting list.
        static::updated(function (Event $event): void {
            if ($event->wasChanged(['capacity', 'status'])) {
                app(RegistrationService::class)->promoteWaiting($event->id);
            }
        });
    }

    /** @return Attribute<string|null, string|null> */
    protected function description(): Attribute
    {
        return Attribute::set(fn (?string $html) => app(HtmlSanitizer::class)->clean($html));
    }

    /** @return Attribute<string|null, string|null> */
    protected function description2nd(): Attribute
    {
        return Attribute::set(fn (?string $html) => app(HtmlSanitizer::class)->clean($html));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'capacity' => 'integer'];
    }
}
