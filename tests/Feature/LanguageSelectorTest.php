<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LanguageSelectorTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_language_partial_page_renders_for_guests(): void
    {
        $response = $this->get(route('language.index'));

        $response->assertOk();
        $response->assertSee('name="locale"', false);
        $response->assertSee('name="redirect"', false);
    }

    #[Test]
    public function the_language_partial_page_offers_every_supported_locale(): void
    {
        $response = $this->get(route('language.index'));

        $response->assertOk();

        foreach (array_keys(\App\Services\LocalizationService::getSupportedLocales()) as $code) {
            $response->assertSee('value="' . $code . '"', false);
        }
    }

    #[Test]
    public function the_current_language_endpoint_reports_the_active_locale(): void
    {
        $response = $this->getJson(route('language.current'));

        $response->assertOk();
        $response->assertJsonPath('locale', app()->getLocale());
        $response->assertJsonStructure(['locale', 'supported']);
    }
}
