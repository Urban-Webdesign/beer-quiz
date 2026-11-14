<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function event(array $attrs = []): Event
    {
        return Event::create(array_merge([
            'name' => 'PBQ test',
            'date' => now()->addDays(7),
            'register_from' => now()->subDay(),
            'capacity' => 2,
            'waitlist_enabled' => false,
        ], $attrs));
    }

    private function register(Event $event, string $team)
    {
        return $this->postJson("/api/events/{$event->id}/register", [
            'team_name' => $team,
            'captain_name' => 'Kapitán',
            'phone' => '777 123 456',
        ]);
    }

    public function test_registers_until_capacity_then_rejects(): void
    {
        $event = $this->event();

        $this->register($event, 'A')->assertOk()->assertJson(['status' => 'confirmed']);
        $this->register($event, 'B')->assertOk();
        $this->register($event, 'C')->assertStatus(409)->assertJson(['code' => 'full']);

        $this->assertSame(2, Registration::count());
    }

    public function test_last_free_spot_is_given_to_only_one_team(): void
    {
        $event = $this->event(['capacity' => 1]);

        $this->register($event, 'První')->assertOk();
        $this->register($event, 'Druhý')->assertStatus(409);

        $this->assertSame(1, Registration::count());
    }

    public function test_full_event_with_waitlist_puts_team_on_waitlist(): void
    {
        $event = $this->event(['capacity' => 1, 'waitlist_enabled' => true]);

        $this->register($event, 'První')->assertOk()->assertJson(['status' => 'confirmed']);
        $this->register($event, 'Druhý')->assertOk()->assertJson(['status' => 'waitlist']);

        $this->assertSame(1, Registration::confirmed()->count());
        $this->assertSame(1, Registration::waitlisted()->count());
    }

    public function test_public_list_hides_waitlist_and_phones(): void
    {
        $event = $this->event(['capacity' => 1, 'waitlist_enabled' => true]);
        $this->register($event, 'První');
        $this->register($event, 'Druhý');

        $response = $this->getJson("/api/events/{$event->id}/registrations")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertHeader('X-Waitlist-Count', '1');

        $this->assertArrayNotHasKey('phone', $response->json(0));

        $this->getJson('/api/events')->assertJsonPath('0.registrations_count', 1)
            ->assertJsonPath('0.waitlist_count', 1);
    }

    public function test_team_name_is_unique_case_insensitively(): void
    {
        $event = $this->event();

        $this->register($event, 'Pivní Kamoši')->assertOk();
        $this->register($event, '  pivní kamoši ')->assertStatus(422)->assertJson(['code' => 'name_taken']);
    }

    public function test_registration_closed_before_open_date_and_after_event(): void
    {
        $this->register($this->event(['register_from' => now()->addDay()]), 'A')->assertStatus(409);
        $this->register($this->event(['date' => now()->subDay()]), 'A')->assertStatus(409);
    }

    public function test_public_api_is_cached_but_refreshed_after_changes(): void
    {
        $event = $this->event(['date' => now()->subDay()]);
        $team = \App\Models\Team::create(['name' => 'Opera']);
        \App\Models\Result::create(['event_id' => $event->id, 'team_id' => $team->id, 'score' => 9, 'position' => 1]);

        $this->getJson('/api/event-results')->assertOk()->assertJsonPath('results.0.team.name', 'Opera');
        $this->getJson("/api/event-results/{$event->id}")->assertOk();
        $this->getJson('/api/teams')->assertOk()->assertJsonPath('0.name', 'Opera');
        $this->getJson('/api/events-with-gallery')->assertOk();
        $this->getJson('/api/events')->assertJsonPath('0.winning_team', 'Opera');

        $team->update(['name' => 'Opera CZ']);
        $this->getJson('/api/events')->assertJsonPath('0.winning_team', 'Opera CZ');
        $this->getJson('/api/teams')->assertJsonPath('0.name', 'Opera CZ');

        $this->getJson('/api/event-results/999')->assertNotFound();
        $this->getJson('/api/events/999/registrations')->assertNotFound();
    }
}
