<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LocalePreferencesTest extends TestCase
{
    public function test_locale_cookie_is_shared_with_inertia_and_document_direction(): void
    {
        $this->withCookie('cabinet-language', 'ar')
            ->get('/')
            ->assertOk()
            ->assertSee('lang="ar"', false)
            ->assertSee('dir="rtl"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('locale.current', 'ar')
                ->where('locale.default', 'fr')
                ->has('locale.supported', 3)
                ->etc());
    }
}
