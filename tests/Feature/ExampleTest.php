<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_visiting_the_home_page_are_sent_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }
}