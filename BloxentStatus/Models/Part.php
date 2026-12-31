<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Something that works or does not: a machine, a place, the shop itself. */
class Part extends Model
{
    public const array KINDS = ['hand' => 'By hand only', 'http' => 'A web address', 'tcp' => 'A port of a machine'];

    protected $table = 'ext_bloxent_status_parts';

    protected $guarded = [];

    protected $casts = ['products' => 'array', 'is_on' => 'boolean', 'checked_at' => 'datetime', 'slow_ms' => 'integer', 'fails' => 'integer', 'ms' => 'integer'];

    public function days(): HasMany
    {
        return $this->hasMany(Day::class);
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'ext_bloxent_status_event_part');
    }

    /** What the last look says. Without a fresh one we do not know, and say so. */
    public function seen(): string
    {
        return $this->kind === 'hand' ? 'up' : ($this->checked_at?->gt(now()->subMinutes(10)) ? $this->state : 'unknown');
    }
}
