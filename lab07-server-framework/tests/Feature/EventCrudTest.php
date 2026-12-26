<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $organizer;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->organizer = User::factory()->organizer()->create();
        $this->student = User::factory()->create();
    }

    private function ownedEvent(array $attributes = []): Event
    {
        return Event::factory()->for($this->organizer, 'organizer')->create($attributes);
    }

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
            'event_id' => $event->id,
            'attendance_mode' => 'in_person',
            'terms' => '1',
        ], $overrides);
    }

    public function test_organizer_can_create_an_event(): void
    {
        $this->actingAs($this->organizer)->post('/organizer/events', $this->eventPayload())
            ->assertRedirect()
            ->assertSessionHas('success', 'Event created.');

        $this->assertDatabaseHas('events', ['title' => 'Laravel Study Group', 'organizer_id' => $this->organizer->id]);
    }

    public function test_invalid_event_is_rejected_and_input_kept(): void
    {
        $this->actingAs($this->organizer)->from('/organizer/events/create')
            ->post('/organizer/events', $this->eventPayload(['title' => '', 'capacity' => 0, 'status' => 'secret']))
            ->assertRedirect('/organizer/events/create')
            ->assertSessionHasErrors(['title', 'capacity', 'status'])
            ->assertSessionHasInput('venue', 'Library Room 2');

        $this->assertDatabaseCount('events', 0);
    }

    public function test_organizer_can_read_update_and_delete_an_event(): void
    {
        $event = $this->ownedEvent();
        Registration::factory()->create(['event_id' => $event->id]);
        $this->actingAs($this->organizer);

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
        $event = $this->ownedEvent(['capacity' => 5]);
        Registration::factory()->count(3)->create(['event_id' => $event->id]);

        $this->actingAs($this->organizer)->put("/organizer/events/{$event->id}", $this->eventPayload(['capacity' => 2]))
            ->assertSessionHasErrors('capacity');
    }

    public function test_valid_registration_is_saved(): void
    {
        $event = Event::factory()->create(['capacity' => 2]);

        $this->actingAs($this->student)->post('/registrations', $this->registrationPayload($event))
            ->assertOk()
            ->assertSee('Registration received');

        $this->assertDatabaseHas('registrations', ['event_id' => $event->id, 'user_id' => $this->student->id, 'email' => $this->student->email]);
    }

    public function test_invalid_registration_is_rejected(): void
    {
        $event = Event::factory()->create();

        $this->actingAs($this->student)->post('/registrations', $this->registrationPayload($event, ['name' => '', 'attendance_mode' => 'teleport']))
            ->assertSessionHasErrors(['name', 'attendance_mode']);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_duplicate_registration_is_rejected(): void
    {
        $event = Event::factory()->create();
        Registration::factory()->create(['event_id' => $event->id, 'user_id' => $this->student->id, 'email' => $this->student->email]);

        $this->actingAs($this->student)->post('/registrations', $this->registrationPayload($event))
            ->assertSessionHasErrors(['event_id' => 'You are already registered for this event.']);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_full_event_is_rejected(): void
    {
        $event = Event::factory()->create(['capacity' => 1]);
        Registration::factory()->create(['event_id' => $event->id]);

        $this->actingAs($this->student)->post('/registrations', $this->registrationPayload($event))
            ->assertSessionHasErrors(['event_id' => 'This event is full.']);

        $this->assertDatabaseCount('registrations', 1);
    }

    public function test_transaction_rolls_back_when_second_operation_fails(): void
    {
        $event = Event::factory()->create(['capacity' => 5]);

        Registration::created(fn () => throw new RuntimeException('Forced failure'));
        $this->withoutExceptionHandling();

        try {
            $this->actingAs($this->student)->post('/registrations', $this->registrationPayload($event));
            $this->fail('Expected forced failure.');
        } catch (RuntimeException $e) {
            $this->assertSame('Forced failure', $e->getMessage());
        }

        $this->assertDatabaseCount('registrations', 0);
    }
}
