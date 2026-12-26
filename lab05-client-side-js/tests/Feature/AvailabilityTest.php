<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_remaining_capacity_as_json(): void
    {
        $event = Event::factory()->create(['capacity' => 10]);
        Registration::factory()->count(3)->create(['event_id' => $event->id]);

        $this->getJson("/events/{$event->id}/availability")
            ->assertOk()
            ->assertExactJson(['id' => $event->id, 'capacity' => 10, 'registered' => 3, 'seats_left' => 7]);
    }

    public function test_full_event_reports_zero_seats(): void
    {
        $event = Event::factory()->create(['capacity' => 1]);
        Registration::factory()->create(['event_id' => $event->id]);

        $this->getJson("/events/{$event->id}/availability")->assertOk()->assertJsonPath('seats_left', 0);
    }

    public function test_unknown_or_unpublished_event_returns_json_404(): void
    {
        $draft = Event::factory()->draft()->create();

        $this->getJson('/events/999/availability')->assertNotFound()->assertJsonStructure(['message']);
        $this->getJson("/events/{$draft->id}/availability")->assertNotFound();
    }

    public function test_server_side_available_filter_works_without_javascript(): void
    {
        $open = Event::factory()->create(['title' => 'Open seats talk', 'capacity' => 5]);
        $full = Event::factory()->create(['title' => 'Packed talk', 'capacity' => 1]);
        Registration::factory()->create(['event_id' => $full->id]);

        $this->get('/?available=1')->assertOk()->assertSee($open->title)->assertDontSee('Packed talk');
    }

    public function test_cards_expose_data_attributes_for_progressive_filtering(): void
    {
        Event::factory()->create(['title' => 'Chess club', 'category' => 'club', 'capacity' => 4]);

        $this->get('/')
            ->assertSee('data-event-card', false)
            ->assertSee('data-category="club"', false)
            ->assertSee('data-seats="4"', false);
    }
}
