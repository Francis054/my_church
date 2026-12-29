<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageTest extends TestCase
{
    public function test_the_app_page_loads(): void
    {
        $this->withoutVite()->get('/')->assertOk()->assertSee('id="app"', false);
    }
}
