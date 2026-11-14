<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\Result;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TeamMergeTest extends TestCase
{
    use RefreshDatabase;

    private function event(string $name): Event
    {
        return Event::create(['name' => $name, 'date' => now()->addDay(), 'capacity' => 9]);
    }

    public function test_merge_moves_results_and_keeps_old_name_as_alias(): void
    {
        $main = Team::create(['name' => 'Pivní Kamoši']);
        $typo = Team::create(['name' => 'pivni kamosi']);
        $e1 = $this->event('1');
        $e2 = $this->event('2');
        Result::create(['event_id' => $e1->id, 'team_id' => $main->id, 'score' => 10, 'position' => 1]);
        Result::create(['event_id' => $e2->id, 'team_id' => $typo->id, 'score' => 5, 'position' => 2]);

        $typo->mergeInto($main);

        $this->assertDatabaseMissing('teams', ['id' => $typo->id]);
        $this->assertSame(2, $main->results()->count());
        $this->assertSame($main->id, Team::findByName('PIVNI KAMOSI')->id);
    }

    public function test_registration_resolves_to_main_team_name(): void
    {
        $main = Team::create(['name' => 'Pivní Kamoši']);
        $typo = Team::create(['name' => 'Pivni Kamosi']);
        $typo->mergeInto($main);

        $event = $this->event('1');
        $registration = Registration::create(['event_id' => $event->id, 'name' => 'pivni kamosi', 'leader' => 'X', 'phone' => '777123456']);

        $this->assertTrue($registration->team_exists);
        $this->assertSame('Pivní Kamoši', $registration->display_name);
    }

    public function test_merge_refused_when_both_teams_played_same_event(): void
    {
        $a = Team::create(['name' => 'A']);
        $b = Team::create(['name' => 'a ']);
        $event = $this->event('1');
        Result::create(['event_id' => $event->id, 'team_id' => $a->id, 'score' => 1, 'position' => 1]);
        Result::create(['event_id' => $event->id, 'team_id' => $b->id, 'score' => 1, 'position' => 2]);

        $this->expectException(ValidationException::class);
        try {
            $b->mergeInto($a);
        } finally {
            $this->assertDatabaseHas('teams', ['id' => $b->id]);
            $this->assertSame(1, $b->results()->count());
        }
    }

    public function test_team_profile_flags_shootouts(): void
    {
        $a = Team::create(['name' => 'A']);
        $b = Team::create(['name' => 'B']);
        $e1 = $this->event('1');
        $e2 = $this->event('2');
        Result::create(['event_id' => $e1->id, 'team_id' => $a->id, 'score' => 10, 'position' => 1]);
        Result::create(['event_id' => $e1->id, 'team_id' => $b->id, 'score' => 10, 'position' => 2]);
        Result::create(['event_id' => $e2->id, 'team_id' => $a->id, 'score' => 8, 'position' => 1]);

        $data = $this->getJson("/api/teams/{$a->id}")->assertOk()->json();

        $this->assertSame(1, $data['stats']['shootouts']);
        $byEvent = collect($data['participations'])->keyBy('event.id');
        $this->assertTrue($byEvent[$e1->id]['shootout']);
        $this->assertFalse($byEvent[$e2->id]['shootout']);
    }
}
