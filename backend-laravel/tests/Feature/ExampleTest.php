<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_page_reveals_nothing(): void
    {
        $this->get('/')
            ->assertNotFound()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee('Laravel');
    }
}
