<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_from_home_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_out_of_scope_public_pages_are_gone(): void
    {
        $this->get('/courses')->assertNotFound();
        $this->get('/apply-teacher')->assertNotFound();
        $this->get('/register')->assertNotFound();
    }
}
