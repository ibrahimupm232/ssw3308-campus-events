<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_uses_resource_shape_pagination_and_iso_dates(): void
    {
        Event::factory()->count(3)->create();
        Event::factory()->draft()->create();

        $response = $this->getJson('/api/v1/events?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonStructure(['data' => [['id', 'title', 'category', 'status', 'starts_at', 'capacity', 'seats_left']], 'links', 'meta']);

        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/', $response->json('data.0.starts_at'));
    }

    public function test_filter_and_sort_are_applied(): void
    {
        Event::factory()->create(['title' => 'B club', 'category' => 'club']);
        Event::factory()->create(['title' => 'A club', 'category' => 'club']);
        Event::factory()->create(['title' => 'Talk', 'category' => 'talk']);

        $this->getJson('/api/v1/events?filter[category]=club&sort=title')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'A club');

        $this->getJson('/api/v1/events?filter[category]=club&sort=-title')->assertJsonPath('data.0.title', 'B club');
    }

    public function test_unsupported_sort_and_filter_are_rejected(): void
    {
        $this->getJson('/api/v1/events?sort=password')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('sort');

        $this->getJson('/api/v1/events?filter[organizer_id]=1')->assertUnprocessable();
    }

    public function test_detail_returns_published_event_and_hides_drafts(): void
    {
        $event = Event::factory()->create();
        $draft = Event::factory()->draft()->create();

        $this->getJson("/api/v1/events/{$event->id}")->assertOk()->assertJsonPath('data.id', $event->id);
        $this->getJson("/api/v1/events/{$draft->id}")->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->getJson('/api/v1/events/9999')->assertNotFound();
    }
}
