<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A request for a custom event from the public enquiry form. Private data: never observed by the content webhook.
 *
 * @property Carbon|null $event_date
 */
#[Fillable(['name', 'phone', 'email', 'event_type_id', 'event_date', 'guests', 'budget', 'message', 'status'])]
class Enquiry extends Model
{
    public const NEW = 'new';

    public const CONTACTED = 'contacted';

    public const CLOSED = 'closed';

    public const STATUSES = [self::NEW, self::CONTACTED, self::CLOSED];

    /** @return BelongsTo<EventType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(EventType::class, 'event_type_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['event_date' => 'date', 'guests' => 'integer', 'budget' => 'integer'];
    }
}
