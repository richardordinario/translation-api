<?php

namespace Tests\Feature\Docs;

use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    public function test_swagger_ui_page_is_available(): void
    {
        $this->get('/docs/api')
            ->assertOk()
            ->assertSee('/docs/openapi.yaml');
    }

    public function test_openapi_spec_is_available(): void
    {
        $this->get('/docs/openapi.yaml')
            ->assertOk()
            ->assertHeader('content-type', 'application/x-yaml; charset=UTF-8')
            ->assertSee('openapi: 3.1.0');
    }
}
