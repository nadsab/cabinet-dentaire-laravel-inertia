<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CabinetAssistantTest extends TestCase
{
    public function test_public_assistant_returns_openai_answer(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4.1-mini',
            'services.openai.max_output_tokens' => 140,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'output_text' => 'Vous pouvez demander un rendez-vous en ligne sans compte patient.',
            ]),
        ]);

        $this->postJson(route('assistant.cabinet'), [
            'message' => 'Comment prendre rendez-vous ?',
        ])
            ->assertOk()
            ->assertJson([
                'answer' => 'Vous pouvez demander un rendez-vous en ligne sans compte patient.',
            ]);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $request->hasHeader('Authorization', 'Bearer test-openai-key')
                && $request['model'] === 'gpt-4.1-mini'
                && $request['max_output_tokens'] === 140;
        });
    }

    public function test_public_assistant_validates_message(): void
    {
        Http::fake();

        $this->postJson(route('assistant.cabinet'), [
            'message' => 'a',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);

        Http::assertNothingSent();
    }

    public function test_public_assistant_returns_local_fallback_when_openai_fails(): void
    {
        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-4.1-mini',
            'services.openai.max_output_tokens' => 140,
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([], 500),
        ]);

        $response = $this->postJson(route('assistant.cabinet'), [
            'message' => 'Comment demander un RDV ?',
        ])
            ->assertOk();

        $this->assertStringContainsString('Pour demander un RDV', $response->json('answer'));
        $this->assertStringContainsString('paiement demo', $response->json('answer'));

        Http::assertSentCount(1);
    }

    public function test_public_assistant_returns_local_fallback_without_openai_key(): void
    {
        config([
            'services.openai.key' => null,
        ]);

        Http::fake();

        $response = $this->postJson(route('assistant.cabinet'), [
            'message' => "Paiement d'acompte",
        ])
            ->assertOk();

        $this->assertStringContainsString("L'acompte se fait sur le site", $response->json('answer'));

        Http::assertNothingSent();
    }

    public function test_public_assistant_uses_requested_locale_for_local_fallback(): void
    {
        config([
            'services.openai.key' => null,
        ]);

        Http::fake();

        $response = $this->postJson(route('assistant.cabinet'), [
            'message' => 'كيف أطلب موعد؟',
            'locale' => 'ar',
        ])
            ->assertOk();

        $this->assertStringContainsString('لطلب موعد', $response->json('answer'));

        Http::assertNothingSent();
    }
}
