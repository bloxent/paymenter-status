<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Something that works or does not: a machine, a place, the shop itself. */
class Part extends Model
{
    public const array KINDS = ['hand' => 'By hand only', 'http' => 'A web address', 'tcp' => 'A port of a machine', 'ping' => 'A ping to a machine', 'dns' => 'A name (DNS)', 'cert' => 'A certificate', 'beat' => 'A program that calls us'];

    protected $table = 'ext_bloxent_status_parts';

    protected $guarded = [];

    protected $casts = ['products' => 'array', 'is_on' => 'boolean', 'checked_at' => 'datetime', 'slow_ms' => 'integer', 'every' => 'integer', 'warn_days' => 'integer', 'beat_at' => 'datetime', 'valid_to' => 'datetime', 'warned_for' => 'datetime', 'fails' => 'integer', 'ms' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (self $part): void {
            $part->kind === 'beat' && ! $part->token && $part->token = Str::random(40);
            // Another thing to look at: what was seen before says nothing about it.
            if ($part->exists && ($part->isDirty(['kind', 'target']) || $part->kind === 'dns' && $part->isDirty('record'))) {
                $part->forceFill(['state' => 'up', 'fails' => 0, 'ms' => null, 'said' => null, 'checked_at' => null, 'valid_to' => null, 'warned_for' => null, 'beat_at' => null]);
            }
        });
    }

    /** When something is wrong we look each minute, however seldom we look otherwise. */
    public function isDue(): bool
    {
        return $this->checked_at === null || $this->kind === 'beat' || $this->fails > 0 || $this->checked_at->lte(now()->subSeconds($this->every * 60 - 30));
    }

    /** A tenth of the time more, at least a minute: programs are not clocks. */
    public function isLate(): bool
    {
        return $this->beat_at !== null && $this->beat_at->lt(now()->subSeconds((int) max(60, $this->every * 6) + $this->every * 60));
    }

    /** Whether it has a speed worth drawing. */
    public function isTimed(): bool
    {
        return in_array($this->kind, ['http', 'tcp', 'ping', 'dns'], true);
    }

    public function hours(): HasMany
    {
        return $this->hasMany(Hour::class);
    }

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
        return $this->kind === 'hand' ? 'up' : ($this->checked_at?->gt(now()->subMinutes(max(10, $this->kind === 'beat' ? 0 : $this->every * 3))) ? $this->state : 'unknown');
    }
}
