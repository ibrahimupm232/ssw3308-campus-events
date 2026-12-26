<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_and_session_is_regenerated(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);
        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-123'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_wrong_password_and_unknown_email_give_the_same_message(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $wrongPassword = $this->post('/login', ['email' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $msgA = session('errors')->first('email');
        $this->flushSession();

        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'nope'])->assertSessionHasErrors('email');
        $msgB = session('errors')->first('email');

        $this->assertSame($msgA, $msgB);
        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->get('/my/registrations')->assertRedirect('/login');
    }

    public function test_organizer_lands_on_their_events_after_login(): void
    {
        $organizer = User::factory()->organizer()->create(['password' => 'secret-pass-123']);

        $this->post('/login', ['email' => $organizer->email, 'password' => 'secret-pass-123'])->assertRedirect('/organizer/events');
    }
}
