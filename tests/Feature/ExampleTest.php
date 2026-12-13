<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_workspace(): void
    {
        $this->get('/')
            ->assertRedirect('/workspace');
    }

    public function test_guest_is_redirected_to_login_from_workspace(): void
    {
        $this->get('/workspace')
            ->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_workspace(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/workspace')
            ->assertOk();
    }
}
