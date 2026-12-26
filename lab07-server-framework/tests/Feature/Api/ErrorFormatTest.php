<?php

namespace Tests\Feature\Api;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class ErrorFormatTest extends TestCase
{
    use RefreshDatabase;

    private const SHAPE = ['status', 'code', 'message', 'correlation_id'];

    public function test_401_403_404_409_422_share_one_shape(): void
    {
        $event = Event::factory()->create(['capacity' => 1]);
        $student = User::factory()->create();

        $this->postJson('/api/v1/events', [])->assertStatus(401)->assertJsonStructure(self::SHAPE);
        $this->getJson('/api/v1/events/9999')->assertStatus(404)->assertJsonStructure(self::SHAPE);
        $this->getJson('/api/v1/events?sort=nope')->assertStatus(422)->assertJsonStructure([...self::SHAPE, 'errors']);

        Sanctum::actingAs($student);
        $this->postJson('/api/v1/events', [])->assertStatus(403)->assertJsonStructure(self::SHAPE);

        $payload = ['name' => 'Badge', 'attendance_mode' => 'online', 'terms' => true];
        $this->postJson("/api/v1/events/{$event->id}/registrations", $payload)->assertCreated();
        $this->postJson("/api/v1/events/{$event->id}/registrations", $payload)->assertStatus(409)->assertJsonStructure(self::SHAPE);
    }

    public function test_500_hides_stack_trace_even_in_debug(): void
    {
        config(['app.debug' => true]);
        Route::get('/api/v1/boom', fn () => throw new RuntimeException('secret DB password is hunter2'));

        $response = $this->getJson('/api/v1/boom')->assertStatus(500)->assertJsonPath('code', 'server_error');

        $this->assertStringNotContainsString('hunter2', $response->getContent());
        $this->assertArrayNotHasKey('trace', $response->json());
    }

    public function test_correlation_id_is_returned_and_reused(): void
    {
        $this->getJson('/api/v1/events')->assertHeader('X-Correlation-ID');

        $this->getJson('/api/v1/events/9999', ['X-Correlation-ID' => 'test-corr-1234'])
            ->assertHeader('X-Correlation-ID', 'test-corr-1234')
            ->assertJsonPath('correlation_id', 'test-corr-1234');

        $id = $this->getJson('/api/v1/events', ['X-Correlation-ID' => '<script>'])->headers->get('X-Correlation-ID');
        $this->assertNotSame('<script>', $id);
    }

    public function test_registration_log_has_ids_but_no_personal_data(): void
    {
        Log::spy();
        $event = Event::factory()->create();
        $student = User::factory()->create();

        Sanctum::actingAs($student);
        $this->postJson("/api/v1/events/{$event->id}/registrations", ['name' => 'Badge', 'attendance_mode' => 'online', 'terms' => true])->assertCreated();

        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) use ($student, $event) {
            return $message === 'registration.created'
                && $context['user_id'] === $student->id
                && $context['event_id'] === $event->id
                && ! array_key_exists('email', $context)
                && ! array_key_exists('password', $context);
        })->once();
    }
}
