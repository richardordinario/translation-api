<?php

namespace Tests\Feature\Locales;

use App\Models\Locale;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_routes_require_authentication(): void
    {
        $this->getJson('/api/locales')->assertUnauthorized();
    }

    public function test_locale_crud_flow_works(): void
    {
        $headers = $this->authHeaders();

        $createResponse = $this->postJson('/api/locales', [
            'code' => 'de',
            'name' => 'German',
        ], $headers);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('data.code', 'de')
            ->assertJsonPath('data.name', 'German');

        $localeId = $createResponse->json('data.id');

        $this->getJson('/api/locales', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.code', 'de');

        $this->getJson("/api/locales/{$localeId}", $headers)
            ->assertOk()
            ->assertJsonPath('data.code', 'de');

        $this->patchJson("/api/locales/{$localeId}", [
            'name' => 'Deutsch',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.name', 'Deutsch');

        $this->deleteJson("/api/locales/{$localeId}", [], $headers)
            ->assertNoContent();
    }

    public function test_used_locale_cannot_be_deleted(): void
    {
        $headers = $this->authHeaders();
        $locale = Locale::query()->create([
            'code' => 'en',
            'name' => 'English',
        ]);
        $translation = Translation::query()->create([
            'key' => 'home.title',
        ]);

        $translation->texts()->create([
            'locale_id' => $locale->id,
            'content' => 'Home',
        ]);

        $this->deleteJson("/api/locales/{$locale->id}", [], $headers)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cannot delete a locale that is used by translations.');
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        $user = User::factory()->create([
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        return [
            'Authorization' => 'Bearer '.$response->json('access_token'),
        ];
    }
}
