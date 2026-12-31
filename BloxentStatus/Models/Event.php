<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A problem, or work that was planned. */
class Event extends Model
{
    public const array STATES = ['looking' => 'We are looking for the reason', 'found' => 'We know the reason', 'watching' => 'It works again, we are watching', 'solved' => 'Solved'];

    protected $table = 'ext_bloxent_status_events';

    protected $guarded = [];

    protected $casts = ['is_auto' => 'boolean', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function parts(): BelongsToMany
    {
        return $this->belongsToMany(Part::class, 'ext_bloxent_status_event_part');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(Update::class)->latest('id');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('starts_at', '<=', now())->where(fn (Builder $one) => $one->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function scopeAhead(Builder $query): void
    {
        $query->where('kind', 'work')->where('starts_at', '>', now());
    }

    /** Planned work goes by the clock, a problem by what we say. */
    public function now(): string
    {
        return match (true) {
            $this->kind !== 'work' => $this->state,
            $this->starts_at->isFuture() => 'planned',
            $this->isOver() => 'done',
            default => 'running',
        };
    }

    public function isOver(): bool
    {
        return $this->ends_at !== null && $this->ends_at->lte(now());
    }

    public function said(): string
    {
        return $this->title ?: __($this->kind === 'work' ? 'bxstatus::t.work' : 'bxstatus::t.auto', ['part' => $this->parts->pluck('name')->join(', ')]);
    }
}
