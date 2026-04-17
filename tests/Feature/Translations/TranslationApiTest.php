<?php

namespace Tests\Feature\Translations;

use App\Models\Locale;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_protected_routes_require_a_valid_bearer_token(): void
    {
        $this->getJson('/api/translations')->assertUnauthorized();
    }

    public function test_translation_can_be_created_and_retrieved(): void
    {
        $headers = $this->authHeaders();

        $storeResponse = $this->postJson('/api/translations', [
            'key' => 'checkout.button.pay_now',
            'translations' => [
                'en' => 'Pay now',
                'fr' => 'Payer maintenant',
            ],
            'tags' => ['checkout', 'web'],
        ], $headers);

        $storeResponse
            ->assertCreated()
            ->assertJsonPath('data.key', 'checkout.button.pay_now')
            ->assertJsonPath('data.translations.en', 'Pay now');

        $translationId = $storeResponse->json('data.id');

        $this->getJson("/api/translations/{$translationId}", $headers)
            ->assertOk()
            ->assertJsonPath('data.tags.0', 'checkout');
    }

    public function test_translations_can_be_filtered_by_tag_and_content_and_exported_by_locale(): void
    {
        $headers = $this->authHeaders();

        $checkout = Translation::query()->create(['key' => 'checkout.button.submit']);
        $landing = Translation::query()->create(['key' => 'landing.hero.title']);

        $en = Locale::query()->create(['code' => 'en', 'name' => 'English']);
        $fr = Locale::query()->create(['code' => 'fr', 'name' => 'French']);
        $checkoutTag = Tag::query()->create(['name' => 'checkout']);
        $marketingTag = Tag::query()->create(['name' => 'marketing']);

        $checkout->texts()->createMany([
            ['locale_id' => $en->id, 'content' => 'Submit order'],
            ['locale_id' => $fr->id, 'content' => 'Soumettre la commande'],
        ]);
        $landing->texts()->createMany([
            ['locale_id' => $en->id, 'content' => 'Welcome to Digitalk'],
            ['locale_id' => $fr->id, 'content' => 'Bienvenue chez Digitalk'],
        ]);

        $checkout->tags()->sync([$checkoutTag->id]);
        $landing->tags()->sync([$marketingTag->id]);

        $this->getJson('/api/translations?tags[0]=checkout&content=Submit&locale=en', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.key', 'checkout.button.submit');

        $this->getJson('/api/translations/export?locale=fr&tags[0]=checkout', $headers)
            ->assertOk()
            ->assertExactJson([
                'checkout.button.submit' => 'Soumettre la commande',
            ]);
    }

    public function test_translation_can_be_updated(): void
    {
        $headers = $this->authHeaders();
        $translation = Translation::query()->create(['key' => 'dashboard.welcome']);
        $locale = Locale::query()->create(['code' => 'en', 'name' => 'English']);
        $tag = Tag::query()->create(['name' => 'web']);

        $translation->texts()->create([
            'locale_id' => $locale->id,
            'content' => 'Welcome',
        ]);
        $translation->tags()->sync([$tag->id]);

        $this->patchJson("/api/translations/{$translation->id}", [
            'translations' => [
                'en' => 'Welcome back',
                'es' => 'Bienvenido de nuevo',
            ],
            'tags' => ['web', 'mobile'],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.translations.es', 'Bienvenido de nuevo')
            ->assertJsonPath('data.tags.1', 'mobile');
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
