<?php

namespace Tests\Feature;

use Tests\TestCase;

final class LocaleTest extends TestCase
{
    public function test_ux_01_switch_to_greek(): void
    {
        $this->post('/locale/el')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Ας ξεκινήσει η μαγεία!');
    }

    public function test_ux_01_reject_unknown_language(): void
    {
        $this->post('/locale/fr')->assertNotFound();
    }
}
