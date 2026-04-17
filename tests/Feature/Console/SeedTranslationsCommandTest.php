<?php

namespace Tests\Feature\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedTranslationsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_large_seed_command_populates_translations(): void
    {
        $this->artisan('translations:seed-large', [
            'count' => 10,
            '--chunk' => 5,
        ])->assertExitCode(0);

        $this->assertDatabaseCount('translations', 10);
        $this->assertDatabaseCount('locales', 3);
    }
}
