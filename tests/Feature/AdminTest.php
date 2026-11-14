<?php

namespace Tests\Feature;

use App\Filament\Resources\EventResource\Pages\EditEvent;
use App\Filament\Resources\EventResource\Pages\EventRegistrations;
use App\Filament\Resources\TeamResource\Pages\EditTeam;
use App\Filament\Resources\TeamResource\Pages\ListTeams;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Result;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function event(array $attrs = []): Event
    {
        return Event::create(array_merge(['name' => 'E', 'date' => now()->addDays(3), 'capacity' => 1, 'waitlist_enabled' => true], $attrs));
    }

    public function test_admin_pages_render(): void
    {
        $event = $this->event();
        $team = Team::create(['name' => 'T']);
        Registration::create(['event_id' => $event->id, 'name' => 'T', 'leader' => 'L', 'phone' => '777123456']);

        foreach (['/admin', '/admin/events', "/admin/events/{$event->id}/edit", "/admin/events/{$event->id}/registrations", '/admin/teams', "/admin/teams/{$team->id}/edit", '/admin/teams/create', '/admin/users'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_edit_event_toggles_waitlist(): void
    {
        $event = $this->event(['waitlist_enabled' => false]);

        Livewire::test(EditEvent::class, ['record' => $event->id])
            ->fillForm(['waitlist_enabled' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($event->fresh()->waitlist_enabled);
    }

    public function test_registration_can_be_renamed_approved_and_linked(): void
    {
        $event = $this->event();
        Registration::create(['event_id' => $event->id, 'name' => 'Prvni', 'leader' => 'L', 'phone' => '777123456']);
        $waiting = Registration::create(['event_id' => $event->id, 'name' => 'Pivni Kamosi', 'leader' => 'L', 'phone' => '777123456', 'status' => 'waitlist']);
        $team = Team::create(['name' => 'Pivní Kamoši']);

        $page = Livewire::test(EventRegistrations::class, ['record' => $event]);

        $page->callTableAction('edit', $waiting, ['name' => 'Pivní  Kamosi', 'leader' => 'Nový', 'phone' => '777 123 457'])->assertHasNoTableActionErrors();
        $this->assertSame('Pivní Kamosi', $waiting->fresh()->name);
        $this->assertSame('777123457', $waiting->fresh()->phone);

        $page->callTableAction('link_team', $waiting, ['team_id' => $team->id])->assertHasNoTableActionErrors();
        $this->assertSame('Pivní Kamoši', $waiting->fresh()->display_name);

        $page->callTableAction('approve', $waiting)->assertHasNoTableActionErrors();
        $this->assertSame('confirmed', $waiting->fresh()->status);
        $this->assertSame(2, $event->confirmedRegistrations()->count()); // nadkapacitně
        $this->assertSame(2, $event->fresh()->capacity); // kapacita se navýšila
    }

    public function test_teams_can_be_merged_and_renamed(): void
    {
        $main = Team::create(['name' => 'Main']);
        $typo = Team::create(['name' => 'Mian']);
        $event = $this->event();
        Result::create(['event_id' => $event->id, 'team_id' => $typo->id, 'score' => 3, 'position' => 1]);

        Livewire::test(ListTeams::class)
            ->callTableBulkAction('merge', [$main, $typo], ['main_id' => $main->id])
            ->assertHasNoTableBulkActionErrors();

        $this->assertDatabaseMissing('teams', ['id' => $typo->id]);
        $this->assertSame(1, $main->results()->count());

        Livewire::test(EditTeam::class, ['record' => $main->id])
            ->fillForm(['name' => 'Main CZ'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($main->id, Team::findByName('Main')->id); // starý název zůstal jako alias
        $this->assertSame($main->id, Team::findByName('mian')->id);
    }

    public function test_results_editor_renders_for_past_event(): void
    {
        $event = $this->event(['date' => now()->subDay()]);
        $team = Team::create(['name' => 'T']);
        Registration::create(['event_id' => $event->id, 'name' => 't', 'leader' => 'L', 'phone' => '777123456']);

        $this->get("/admin/events/{$event->id}/edit")->assertOk();

        Livewire::test(\App\Filament\Resources\EventResource\Widgets\EventResultsEditor::class, ['record' => $event])
            ->set('rows.0.score', 7)
            ->call('save');

        $this->assertSame(7, $team->results()->first()->score);
    }

    public function test_dashboard_widgets_render_and_create_event(): void
    {
        $event = $this->event(['name' => 'Příští kolo']);
        Registration::create(['event_id' => $event->id, 'name' => 'T', 'leader' => 'L', 'phone' => '777123456']);
        Team::create(['name' => 'T']);

        $this->get('/admin')->assertOk();

        Livewire::test(\App\Filament\Widgets\NextEventWidget::class)->assertSee('Příští kolo')->assertSee('Obsazeno 1 z 1');
        Livewire::test(\App\Filament\Widgets\TopTeamsChart::class)->assertOk();
        Livewire::test(\App\Filament\Widgets\EventsPerYearChart::class)->assertOk();

        Livewire::test(\App\Filament\Widgets\CreateEventWidget::class)
            ->fillForm(['name' => 'PBQ 99. kolo', 'capacity' => 5])
            ->callAction('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('events', ['name' => 'PBQ 99. kolo', 'capacity' => 5]);
    }

    public function test_dashboard_prompts_for_missing_results_of_last_played_event(): void
    {
        $this->assertFalse(\App\Filament\Widgets\MissingResultsWidget::canView());

        $event = $this->event(['date' => now()->subDay()]);
        $this->assertTrue(\App\Filament\Widgets\MissingResultsWidget::canView());

        Livewire::test(\App\Filament\Widgets\MissingResultsWidget::class)->assertSee('Doplňte výsledky');
        $this->get('/admin')->assertOk();

        $team = Team::create(['name' => 'T']);
        Result::create(['event_id' => $event->id, 'team_id' => $team->id, 'score' => 5, 'position' => 1]);
        $this->assertFalse(\App\Filament\Widgets\MissingResultsWidget::canView());
    }
}
