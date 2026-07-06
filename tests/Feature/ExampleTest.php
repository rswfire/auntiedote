<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The app is behind a login wall — the home route redirects guests to login.
     */
    public function test_the_home_route_is_behind_auth(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
