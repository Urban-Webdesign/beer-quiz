<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Support\PublicCache;
use Illuminate\Support\Carbon;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
	public function register(Request $request, int $id): JsonResponse
	{
		$event = Event::findOrFail($id);

		$validated = $request->validate([
			'team_name' => 'required|string|max:50',
			'captain_name' => 'required|string|max:50',
			'phone' => [
				'required',
				'string',
				'max:25',
				function ($attribute, $value, $fail) {
					$cleaned = preg_replace('/\s+/', '', $value);
					if (!preg_match('/^(\+[1-9][0-9][0-9])?[1-9][0-9]{8}$/', $cleaned)) {
						$fail('Zadejte platné telefonní číslo');
					}
				},
			],
		], [
			'team_name.required' => 'Název týmu je povinný.',
			'team_name.max' => 'Název týmu může mít maximálně 50 znaků.',
			'captain_name.required' => 'Jméno kapitána je povinné.',
			'captain_name.max' => 'Jméno kapitána může mít maximálně 50 znaků.',
			'phone.required' => 'Telefonní číslo je povinné.',
		]);

		$teamName = trim(preg_replace('/\s+/u', ' ', $validated['team_name']));

		if (! Carbon::parse($event->date)->isFuture() || ($event->register_from && Carbon::parse($event->register_from)->isFuture())) {
			return $this->error('closed', 'Registrace na tuto událost momentálně není otevřená.', 409);
		}

		// Kontrola kapacity a zápis musí proběhnout jako jeden nedělitelný krok –
		// jinak by dva současné požadavky mohly oba vidět "poslední volné místo".
		// Zámek v cache serializuje požadavky napříč procesy, transakce s
		// lockForUpdate je druhá pojistka na úrovni databáze.
		try {
			$result = Cache::lock("event-registration:{$event->id}", 10)->block(8, function () use ($event, $teamName, $validated) {
				return DB::transaction(fn () => $this->createRegistration($event->id, $teamName, $validated));
			});
		} catch (LockTimeoutException) {
			return $this->error('busy', 'Server je právě vytížený, zkuste to prosím za chvíli znovu.', 503);
		}

		if ($result instanceof JsonResponse) {
			return $result;
		}

		PublicCache::flush();

		return response()->json([
			'message' => $result->isWaitlisted()
				? 'Kapacita je naplněná, váš tým jsme zapsali na čekací listinu. V případě zápisu bude tým kontaktován na zadané telefonní číslo.'
				: 'Registrace proběhla úspěšně!',
			'status' => $result->status,
			'registration' => $result->only(['id', 'name', 'leader', 'status']),
		]);
	}

	private function createRegistration(int $eventId, string $teamName, array $validated): Registration|JsonResponse
	{
		/** @var Event $event */
		$event = Event::query()->lockForUpdate()->findOrFail($eventId);

		// porovnání v PHP (mb_strtolower) – nezávislé na tom, jak DB zachází s diakritikou
		$nameTaken = Registration::where('event_id', $event->id)
			->pluck('name')
			->contains(fn ($name) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name))) === mb_strtolower($teamName));

		if ($nameTaken) {
			return $this->error('name_taken', 'Tento název týmu je již obsazen.', 422);
		}

		$confirmed = $event->confirmedRegistrations()->count();
		$isFull = $confirmed >= $event->capacity;

		if ($isFull && ! $event->waitlist_enabled) {
			return $this->error(
				'full',
				'Kapacita události byla právě naplněna, váš tým se bohužel už nevešel. Registrace nebyla odeslána.',
				409,
			);
		}

		return Registration::create([
			'event_id' => $event->id,
			'name' => $teamName,
			'leader' => $validated['captain_name'],
			'phone' => preg_replace('/\s+/', '', $validated['phone']),
			'status' => $isFull ? Registration::STATUS_WAITLIST : Registration::STATUS_CONFIRMED,
		]);
	}

	private function error(string $code, string $message, int $status): JsonResponse
	{
		return response()->json(['code' => $code, 'message' => $message], $status);
	}

	public function showRegistrations(int $id): JsonResponse
	{
		if (! Event::whereKey($id)->exists()) {
			return response()->json([], 404);
		}

		// Veřejný endpoint: žádné telefony, čekací listina jen jako počet.
		$data = PublicCache::remember("registrations.v2.{$id}", function () use ($id) {
			$registrations = Registration::confirmed()
				->where('event_id', $id)
				->orderBy('created_at')
				->orderBy('id')
				->get()
				->map(fn (Registration $r) => [
					'id' => $r->id,
					'name' => $r->display_name,
					'leader' => $r->leader,
					'registered_at' => $r->created_at?->toIso8601String(),
				])
				->values();

			return [
				'registrations' => $registrations,
				'waitlist_count' => Registration::waitlisted()->where('event_id', $id)->count(),
			];
		});

		return response()->json($data['registrations'])
			->header('X-Waitlist-Count', (string) $data['waitlist_count']);
	}
}
