<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Support\PublicCache;

class EventController extends Controller
{
    public function index()
    {
        return response()->json(PublicCache::remember('events.index', function () {
            return Event::with('results.team')
                ->withCount('results as teams_count')
                ->withCount(['registrations as registrations_count' => fn ($q) => $q->where('status', Registration::STATUS_CONFIRMED)])
                ->withCount(['registrations as waitlist_count' => fn ($q) => $q->where('status', Registration::STATUS_WAITLIST)])
                ->orderBy('date', 'desc')
                ->get()
                ->map(function ($event) {
                    $totalPoints = $event->results->sum('score');

                    $event->average_points = $event->teams_count > 0
                        ? round($totalPoints / $event->teams_count, 2)
                        : 0;

                    $event->winning_team = $event->results->where('position', 1)->first()?->team?->name;

                    // výsledky se do odpovědi neposílají, stačí souhrn
                    $event->unsetRelation('results');

                    return $event;
                });
        }));
    }

    public function show($id)
    {
        $event = Event::find($id);

        if (! $event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        return response()->json($event);
    }

	public function upcoming()
	{
		$events = Event::where('date', '>=', now())->orderBy('date')->get();

		if (!$events) {
			return response()->json(['message' => 'Events not found'], 404);
		}

		return response()->json($events);
	}

	public function next()
	{
		// Krátká server cache (zneplatní se i při každé změně dat/registraci) – úvodní stránka
		// tohle volá při každém načtení a výpočet počtů registrací není zadarmo.
		$event = PublicCache::remember('events.next', fn () => Event::where('date', '>=', now())
			->withCount(['registrations as registrations_count' => fn ($q) => $q->where('status', Registration::STATUS_CONFIRMED)])
			->withCount(['registrations as waitlist_count' => fn ($q) => $q->where('status', Registration::STATUS_WAITLIST)])
			->orderBy('date')
			->first(), 60);

		if (! $event) {
			return response()->json(['message' => 'No upcoming event found'], 404);
		}

		return response()->json($event);
	}

    public function gallery()
    {
        return response()->json(PublicCache::remember('events.gallery', fn () => $this->buildGallery()));
    }

    private function buildGallery()
    {
        return Event::query()
            ->whereHas('media', function ($query) {
                $query->where('collection_name', 'gallery');
            })
            ->with('media')
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($event) {
                $gallery = $event->getMedia('gallery');

                if ($gallery->isEmpty()) {
                    return null;
                }

                return [
                    'id' => $event->id,
                    'name' => $event->name,
                    'date' => date('j. n. Y', strtotime($event->date)),
                    'gallery' => $event->getMedia('gallery')
                        ->map(function ($media) {
                            $path = $media->getPath('original') ?? $media->getPath();

                            $width = null;
                            $height = null;

                            if ($path && @is_file($path)) {
                                [$width, $height] = @getimagesize($path) ?: [null, null];
                            }

                            return [
                                'thumb_url'     => $media->getUrl('thumb'),
                                'thumb_srcset'  => $media->getSrcset('thumb'),
                                'large_url'     => $media->getUrl('original'),
                                'large_srcset'  => $media->getSrcset('original'),
                                'width'         => $width,
                                'height'        => $height,
                            ];
                        })
                        ->values()
                        ->toArray(),
                ];
            })
            ->values();
    }

}
