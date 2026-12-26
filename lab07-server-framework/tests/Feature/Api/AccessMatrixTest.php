<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;

    private User $studentA;

    private User $studentB;

    private User $owner;

    private User $otherOrganizer;

    private Event $event;

    protected function setUp(): void
    {
        parent::setUp();
        $this->studentA = User::factory()->create();
        $this->studentB = User::factory()->create();
        $this->owner = User::factory()->organizer()->create();
        $this->otherOrganizer = User::factory()->organizer()->create();
        $this->event = Event::factory()->for($this->owner, 'organizer')->create(['capacity' => 10]);
    }

    private function eventPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'API created event', 'description' => 'Created through the API.', 'category' => 'talk',
            'starts_at' => now()->addMonth()->toIso8601String(), 'venue' => 'Hall A', 'capacity' => 30, 'status' => 'published',
        ], $overrides);
    }

    private function registrationPayload(): array
    {
        return ['name' => 'Badge Name', 'attendance_mode' => 'online', 'terms' => true];
    }

    public function test_everyone_can_list_and_view_published_events(): void
    {
        $this->getJson('/api/v1/events')->assertOk();
        $this->getJson("/api/v1/events/{$this->event->id}")->assertOk();

        foreach ([$this->studentA, $this->owner, $this->otherOrganizer] as $user) {
            Sanctum::actingAs($user);
            $this->getJson("/api/v1/events/{$this->event->id}")->assertOk();
        }
    }

    public function test_draft_is_visible_to_owner_only(): void
    {
        $draft = Event::factory()->draft()->for($this->owner, 'organizer')->create();

        Sanctum::actingAs($this->otherOrganizer);
        $this->getJson("/api/v1/events/{$draft->id}")->assertNotFound();

        Sanctum::actingAs($this->owner);
        $this->getJson("/api/v1/events/{$draft->id}")->assertOk();
    }

    public function test_guest_cannot_create_update_or_delete(): void
    {
        $this->postJson('/api/v1/events', $this->eventPayload())->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $this->putJson("/api/v1/events/{$this->event->id}", $this->eventPayload())->assertUnauthorized();
        $this->deleteJson("/api/v1/events/{$this->event->id}")->assertUnauthorized();
    }

    public function test_student_cannot_create_update_or_delete(): void
    {
        Sanctum::actingAs($this->studentA);

        $this->postJson('/api/v1/events', $this->eventPayload())->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->putJson("/api/v1/events/{$this->event->id}", $this->eventPayload())->assertForbidden();
        $this->deleteJson("/api/v1/events/{$this->event->id}")->assertForbidden();
    }

    public function test_organizer_can_create_and_becomes_owner(): void
    {
        Sanctum::actingAs($this->otherOrganizer);

        $this->postJson('/api/v1/events', $this->eventPayload())->assertCreated();
        $this->assertDatabaseHas('events', ['title' => 'API created event', 'organizer_id' => $this->otherOrganizer->id]);
    }

    public function test_organizer_cannot_assign_event_to_someone_else(): void
    {
        Sanctum::actingAs($this->otherOrganizer);

        $this->postJson('/api/v1/events', $this->eventPayload(['organizer_id' => $this->owner->id]))->assertCreated();
        $this->assertDatabaseHas('events', ['title' => 'API created event', 'organizer_id' => $this->otherOrganizer->id]);
    }

    public function test_non_owner_organizer_cannot_update_or_delete(): void
    {
        Sanctum::actingAs($this->otherOrganizer);

        $this->putJson("/api/v1/events/{$this->event->id}", $this->eventPayload())->assertForbidden();
        $this->deleteJson("/api/v1/events/{$this->event->id}")->assertForbidden();
        $this->assertDatabaseHas('events', ['id' => $this->event->id]);
    }

    public function test_owner_can_update_and_delete(): void
    {
        Sanctum::actingAs($this->owner);

        $this->putJson("/api/v1/events/{$this->event->id}", $this->eventPayload(['title' => 'Renamed']))
            ->assertOk()->assertJsonPath('data.title', 'Renamed');
        $this->deleteJson("/api/v1/events/{$this->event->id}")->assertNoContent();
        $this->assertDatabaseMissing('events', ['id' => $this->event->id]);
    }

    public function test_guest_cannot_register(): void
    {
        $this->postJson("/api/v1/events/{$this->event->id}/registrations", $this->registrationPayload())->assertUnauthorized();
    }

    public function test_organizers_cannot_register(): void
    {
        Sanctum::actingAs($this->owner);
        $this->postJson("/api/v1/events/{$this->event->id}/registrations", $this->registrationPayload())->assertForbidden();
    }

    public function test_student_registers_themselves_and_sees_own_list(): void
    {
        Sanctum::actingAs($this->studentA);

        $this->postJson("/api/v1/events/{$this->event->id}/registrations", $this->registrationPayload())
            ->assertCreated()
            ->assertJsonPath('seats_left', 9);

        $this->assertDatabaseHas('registrations', ['user_id' => $this->studentA->id, 'email' => $this->studentA->email]);
        $this->getJson('/api/v1/me/registrations')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_duplicate_and_full_registrations_return_409(): void
    {
        Sanctum::actingAs($this->studentA);
        $url = "/api/v1/events/{$this->event->id}/registrations";

        $this->postJson($url, $this->registrationPayload())->assertCreated();
        $this->postJson($url, $this->registrationPayload())->assertStatus(409)->assertJsonPath('code', 'conflict');

        $tiny = Event::factory()->create(['capacity' => 1]);
        Registration::factory()->create(['event_id' => $tiny->id]);
        $this->postJson("/api/v1/events/{$tiny->id}/registrations", $this->registrationPayload())
            ->assertStatus(409)->assertJsonPath('message', 'This event is full.');
    }

    public function test_student_cannot_view_or_cancel_another_students_registration(): void
    {
        $registrationOfA = Registration::factory()->create(['event_id' => $this->event->id, 'user_id' => $this->studentA->id]);

        Sanctum::actingAs($this->studentB);
        $this->getJson("/api/v1/registrations/{$registrationOfA->id}")->assertForbidden();
        $this->deleteJson("/api/v1/registrations/{$registrationOfA->id}")->assertForbidden();
        $this->getJson('/api/v1/me/registrations')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->studentA);
        $this->getJson("/api/v1/registrations/{$registrationOfA->id}")->assertOk();
        $this->deleteJson("/api/v1/registrations/{$registrationOfA->id}")->assertNoContent();
    }

    public function test_event_owner_can_view_registration_but_non_owner_cannot(): void
    {
        $registration = Registration::factory()->create(['event_id' => $this->event->id]);

        Sanctum::actingAs($this->otherOrganizer);
        $this->getJson("/api/v1/registrations/{$registration->id}")->assertForbidden();

        Sanctum::actingAs($this->owner);
        $this->getJson("/api/v1/registrations/{$registration->id}")->assertOk();
    }

    public function test_web_organizer_area_enforces_roles_and_ownership(): void
    {
        $this->get('/organizer/events')->assertRedirect('/login');

        $this->actingAs($this->studentA)->get('/organizer/events')->assertForbidden();

        $this->actingAs($this->otherOrganizer)->get("/organizer/events/{$this->event->id}/edit")->assertForbidden();
        $this->actingAs($this->otherOrganizer)->delete("/organizer/events/{$this->event->id}")->assertForbidden();
        $this->actingAs($this->otherOrganizer)->get('/organizer/events')->assertOk()->assertDontSee($this->event->title);

        $this->actingAs($this->owner)->get("/organizer/events/{$this->event->id}/edit")->assertOk();
    }
}
