<?php

namespace App\Models;

use App\Models\Concerns\HasSecondLanguage;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A speaker of one event. */
#[Fillable(['event_id', 'name', 'name_2nd', 'role', 'role_2nd', 'bio', 'bio_2nd', 'image', 'sort_order'])]
class Speaker extends Model
{
    use HasSecondLanguage;

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }
}
