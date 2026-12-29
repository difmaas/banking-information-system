<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    public function test_root_redirects_to_private_backoffice(): void
    {
        $this->get('/')->assertRedirect('/admin');
    }
}
