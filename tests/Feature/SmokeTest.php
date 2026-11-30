<?php

namespace Tests\Feature;

use Tests\TestCase;

final class SmokeTest extends TestCase
{
    public function test_ops_01_landing_is_available(): void
    {
        $this->get('/')->assertOk()->assertSee('Secret Santa');
    }

    public function test_ops_01_health_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
