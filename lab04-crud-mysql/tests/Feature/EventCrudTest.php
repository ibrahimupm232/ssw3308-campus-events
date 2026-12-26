<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Laravel Study Group',
            'description' => 'Weekly peer study session.',
            'category' => 'workshop',
            'starts_at' => now()->addWeek()->format('Y-m-d H:i'),
            'venue' => 'Library Room 2',
            'capacity' => 20,
            'status' => 'published',
        ], $overrides);
    }

    private function registrationPayload(Event $event, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aina Test',
            'email' => 'aina@example.test',
            'event_id' => $event->id,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_organizer_can_create_an_event(): void
    {
        $this->post('/organizer/events', $this->eventPayload())
            ->assertRedirect()
            ->assertSessionHas('success', 'Event created.');

        $this->assertDatabaseHas('events', ['title' => 'Laravel Study Group', 'capacity' => 20]);
    }

    public function test_invalid_event_is_rejected_and_input_kept(): void
    {
        $this->from('/organizer/events/create')
            ->post('/organizer/events', $this->eventPayload(['title' => '', 'capacity' => 0, 'status' => 'secret']))
            ->assertRedirect('/organizer/events/create')
            ->assertSessionHasErrors(['title', 'capacity', 'status'])
            ->assertSessionHasInput('venue', 'Library Room 2');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_organizer_can_read_update_and_delete_an_event(): void
    {
        $event = Event::factory()->create();
        Registration::factory()->create(['event_id' => $event->id]);

        $this->get('/organizer/events')->assertOk()->assertSee($event->title);
        $this->get("/organizer/events/{$event->id}")->assertOk();
        $this->get("/organizer/events/{$event->id}/edit")->assertOk();

        $this->put("/organizer/events/{$event->id}", $this->eventPayload(['title' => 'Renamed event']))
            ->assertRedirect("/organizer/events/{$event->id}");
        $this->assertDatabaseHas('events', ['id' => $event->id, 'title' => 'Renamed event']);

        $this->delete("/organizer/events/{$event->id}")->assertRedirect('/organizer/events');
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_capacity_cannot_be_reduced_below_registrations(): void
    {
        $event = Event::factory()->create(['capacity' => 5]);
        Registration::factory()->count(3)->create(['event_id' => $event->id]);

        $this->put("/organizer/events/{$event->id}", $this->eventPayload(['capacity' => 2]))
            ->assertSessionHasErrors('capacity');
    }

    public function test_valid_registration_is_saved(): void
    {
        $event = Event::factory()->create(['capacity' => 2]);

        $this->post('/registrations', $this->registrationPayload($event))
            ->assertOk()
            ->assertSee('Registration received');

        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'email' => 'aina@example.test']);
    }

    public function test_invalid_registration_is_rejected(): void
    {
        $event = Event::factory()->create();

        $this->post('/registrations', $this->registrationPayload($event, ['email' => 'nope', 'attendance_mode' => 'teleport']))
            ->assertSessionHasErrors(['email', 'attendance_mode']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = Event::factory()->create();
        Registration::factory()->create(['event_id' => $event->id, 'email' => 'aina@example.test']);

        $this->post('/registrations', $this->registrationPayload($event))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_full_event_is_rejected(): void
    {
        $event = Event::factory()->create(['capacity' => 1]);
        Registration::factory()->create(['event_id' => $event->id]);

        $this->post('/registrations', $this->registrationPayload($event))
            ->assertSessionHasErrors(['event_id' => 'This event is full.']);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_transaction_rolls_back_when_second_operation_fails(): void
    {
        $event = Event::factory()->create(['capacity' => 5]);

        Registration::created(fn () => throw new RuntimeException('Forced failure'));
        $this->withoutExceptionHandling();

        try {
            $this->post('/registrations', $this->registrationPayload($event));
            $this->fail('Expected forced failure.');
        } catch (RuntimeException $e) {
            $this->assertSame('Forced failure', $e->getMessage());
        }

        $this->assertDatabaseCount('registrations', 0);
    }
}
