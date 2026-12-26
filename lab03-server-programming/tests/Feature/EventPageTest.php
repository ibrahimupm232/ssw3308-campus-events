<?php

namespace Tests\Feature;

use Tests\TestCase;

class EventPageTest extends TestCase
{
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aina Test',
            'email' => 'aina@example.test',
            'event_id' => 1,
            'attendance_mode' => 'online',
            'terms' => '1',
        ], $overrides);
    }

    public function test_event_list_returns_200(): void
    {
        $this->get('/')->assertOk()->assertSee('Intro to Web Development Workshop');
    }

    public function test_known_event_detail_returns_200(): void
    {
        $this->get('/events/2')->assertOk()->assertSee('Robotics Club Open Day');
    }

    public function test_unknown_event_detail_returns_404(): void
    {
        $this->get('/events/999')->assertNotFound()->assertSee('Event not found');
    }

    public function test_non_numeric_event_id_returns_404(): void
    {
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_invalid_registration_redirects_back_with_errors(): void
    {
        $this->from('/')
            ->post('/registrations', $this->validPayload(['email' => 'not-an-email', 'terms' => null, 'event_id' => 999]))
            ->assertStatus(302)
            ->assertRedirect('/')
            ->assertSessionHasErrors(['email', 'terms', 'event_id'])
            ->assertSessionHasInput('name', 'Aina Test');
    }

    public function test_valid_registration_shows_confirmation(): void
    {
        $this->post('/registrations', $this->validPayload())
            ->assertOk()
            ->assertSee('Registration received')
            ->assertSee('Intro to Web Development Workshop');
    }

    public function test_user_input_is_escaped(): void
    {
        $this->post('/registrations', $this->validPayload(['name' => '<script>alert(1)</script>']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
