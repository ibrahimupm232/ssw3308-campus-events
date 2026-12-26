<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExplorerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_explorer_page_mounts_one_vue_root_with_config_only(): void
    {
        $this->get('/explorer')
            ->assertOk()
            ->assertSee('id="event-explorer"', false)
            ->assertSee('data-api-base', false)
            ->assertSee('name="csrf-token"', false);
    }

    public function test_events_json_has_contract_shape_and_pagination(): void
    {
        Event::factory()->count(8)->create();
        Event::factory()->draft()->create();

        $this->getJson('/explorer/events')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('meta.total', 8)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonStructure(['data' => [['id', 'title', 'description', 'category', 'starts_at', 'venue', 'capacity', 'seats_left']]]);

        $this->getJson('/explorer/events?page=2')->assertJsonCount(2, 'data');
    }

    public function test_events_json_applies_filters(): void
    {
        Event::factory()->create(['title' => 'Chess club night', 'category' => 'club', 'capacity' => 2]);
        $full = Event::factory()->create(['title' => 'Chess finals', 'category' => 'club', 'capacity' => 1]);
        Registration::factory()->create(['event_id' => $full->id]);
        Event::factory()->create(['title' => 'Yoga', 'category' => 'sports']);

        $this->getJson('/explorer/events?q=Chess&category=club&available=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Chess club night');
    }

    public function test_events_json_rejects_unknown_category(): void
    {
        $this->getJson('/explorer/events?category=hacking')->assertUnprocessable()->assertJsonValidationErrors('category');
    }

    public function test_json_registration_returns_201_and_new_capacity(): void
    {
        $event = Event::factory()->create(['capacity' => 3]);

        $this->actingAs(User::factory()->create())->postJson('/registrations', [
            'name' => 'Aina Test', 'event_id' => $event->id,
            'attendance_mode' => 'online', 'terms' => '1',
        ])->assertCreated()->assertJsonPath('seats_left', 2)->assertJsonPath('data.event_id', $event->id);
    }

    public function test_json_registration_returns_422_with_field_keys(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create())->postJson('/registrations', ['event_id' => $event->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'attendance_mode', 'terms']);
    }
}
