<?php

namespace App\Models;

use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Image\Enums\Fit;

class Event extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['name', 'date', 'shootout', 'register_from', 'capacity', 'waitlist_enabled'];

	public function registerMediaCollections(): void
	{
		$this->addMediaCollection('gallery')
            ->useDisk('public')
            ->withResponsiveImages();
	}

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->format('webp')
            ->fit(Fit::Max, 400, 300)
            ->optimize()
            ->performOnCollections('gallery');

        $this
            ->addMediaConversion('original')
            ->format('webp')
            ->fit(Fit::Max, 1600, 1200)
            ->optimize()
            ->performOnCollections('gallery');
    }

    /**
     * Nejbližší nadcházející událost s počty registrací (jako pole, null když žádná není).
     * Krátká server cache; zneplatní se i při každé změně dat či registraci.
     */
    public static function nextForPublic(): ?array
    {
        return PublicCache::remember('events.next', fn () => static::where('date', '>=', now())
            ->withCount(['registrations as registrations_count' => fn ($q) => $q->where('status', Registration::STATUS_CONFIRMED)])
            ->withCount(['registrations as waitlist_count' => fn ($q) => $q->where('status', Registration::STATUS_WAITLIST)])
            ->orderBy('date')
            ->first(), 60);
    }

    /**
     * Souhrnné statistiky pro úvodní stránku (stejné hodnoty, jaké dřív skládal frontend
     * z /api/events a /api/teams): odehraná kola, počet týmů a vítěz posledního kola.
     */
    public static function homeStats(): array
    {
        return PublicCache::remember('home.stats', function () {
            $last = static::has('results')->orderByDesc('date')->first();
            $winner = $last
                ? Result::where('event_id', $last->id)->where('position', 1)->with('team')->first()?->team?->name
                : null;

            return [
                'rounds' => static::has('results')->count(),
                'teams' => Team::count(),
                'lastWinner' => $winner,
                'lastRoundId' => $last?->id,
            ];
        });
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'results', 'event_id', 'team_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

	/** Všechny registrace (potvrzené i čekací listina). */
	public function registrations(): HasMany
	{
		return $this->hasMany(Registration::class);
	}

	public function confirmedRegistrations(): HasMany
	{
		return $this->registrations()->where('status', Registration::STATUS_CONFIRMED);
	}

	public function waitlistRegistrations(): HasMany
	{
		return $this->registrations()->where('status', Registration::STATUS_WAITLIST);
	}

	protected function casts(): array
	{
		return ['waitlist_enabled' => 'boolean'];
	}
}
