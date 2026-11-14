<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_WAITLIST = 'waitlist';

    protected $fillable = ['event_id', 'name', 'leader', 'phone', 'status'];

    protected $attributes = ['status' => self::STATUS_CONFIRMED];

    private ?Team $resolvedTeam = null;
    private bool $teamResolved = false;

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CONFIRMED);
    }

    public function scopeWaitlisted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_WAITLIST);
    }

    public function isWaitlisted(): bool
    {
        return $this->status === self::STATUS_WAITLIST;
    }

    /** Tým, který odpovídá názvu registrace (hlavní název nebo alias). */
    public function getTeamAttribute(): ?Team
    {
        if (! $this->teamResolved) {
            $this->resolvedTeam = Team::findByName($this->name);
            $this->teamResolved = true;
        }

        return $this->resolvedTeam;
    }

    public function getTeamExistsAttribute(): bool
    {
        return $this->team !== null;
    }

    /** Hlavní jméno týmu, pokud je tým propojený; jinak název zadaný při registraci. */
    public function getDisplayNameAttribute(): string
    {
        return $this->team?->name ?? $this->name;
    }

    protected static function booted(): void
    {
        static::saved(fn (self $r) => $r->teamResolved = false);
    }
}
