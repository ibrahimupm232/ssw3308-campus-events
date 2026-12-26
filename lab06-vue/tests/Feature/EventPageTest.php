<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_list_shows_only_published_events(): void
    {
        Event::factory()->create(['title' => 'Visible Talk']);
        Event::factory()->draft()->create(['title' => 'Hidden Draft']);

        $this->get('/')->assertOk()->assertSee('Visible Talk')->assertDontSee('Hidden Draft');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $event = Event::factory()->create();

        $this->get("/events/{$event->id}")->assertOk()->assertSee($event->title);
    }

    public function test_unknown_and_draft_event_detail_return_404(): void
    {
        $draft = Event::factory()->draft()->create();

        $this->get('/events/999')->assertNotFound()->assertSee('Event not found');
        $this->get("/events/{$draft->id}")->assertNotFound();
    }

    public function test_search_filter_is_applied_and_preserved_in_pagination(): void
    {
        Event::factory()->count(12)->create(['title' => 'Robotics session', 'category' => 'club']);
        Event::factory()->create(['title' => 'Poetry evening']);

        $this->get('/?q=Robotics&category=club')
            ->assertOk()
            ->assertDontSee('Poetry evening')
            ->assertSee('q=Robotics&amp;category=club&amp;page=2', false);
    }
}
