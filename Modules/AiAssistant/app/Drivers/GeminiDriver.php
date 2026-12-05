<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Drivers;

use Illuminate\Http\Client\Response as HttpResponse;
use InvoiceShelf\Modules\Ai\Exceptions\AiException;

/**
 * Google Gemini driver via Google's OpenAI-compatible endpoint.
 *
 * Endpoint: https://generativelanguage.googleapis.com/v1beta/openai
 * Auth:     Bearer token with a Google AI Studio / Gemini API key
 */
class GeminiDriver extends OpenAiCompatibleDriver
{
    public const DEFAULT_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/openai';

    protected function providerName(): string
    {
        return 'Google Gemini';
    }

    protected function defaultBaseUrl(): string
    {
        return self::DEFAULT_BASE_URL;
    }

    protected function resolveConfiguredBaseUrl(): string
    {
        $configured = trim((string) ($this->config['base_url'] ?? ''));

        // Guard against a stale OpenRouter base URL carried over when switching providers.
        if ($configured === '' || str_contains($configured, 'openrouter.ai')) {
            return self::DEFAULT_BASE_URL;
        }

        return $configured;
    }

    /**
     * Gemini rejects object schemas whose `properties` map is empty, so strip
     * `parameters` cleanly on zero-argument tools.
     */
    protected function prepareToolsPayload(array $tools): array
    {
        return array_map(static function (array $tool): array {
            $properties = $tool['function']['parameters']['properties'] ?? null;
            if (is_object($properties) && get_object_vars($properties) === []) {
                unset($tool['function']['parameters']);
            } elseif (is_array($properties) && $properties === []) {
                unset($tool['function']['parameters']);
            }

            return $tool;
        }, $tools);
    }

    protected function throwIfUnsuccessful(HttpResponse $response, string $context): void
    {
        if ($response->successful()) {
            return;
        }

        $status = $response->status();
        $errorBody = (string) ($response->json('error.message') ?? $response->json('0.error.message') ?? $response->body());
        $lower = strtolower($errorBody);

        if (in_array($status, [401, 403], true)
            || ($status === 400 && (str_contains($lower, 'api key') || str_contains($lower, 'api_key_invalid')))) {
            throw new AiException('Invalid Google Gemini API key', 'invalid_key');
        }

        if ($status === 429) {
            throw new AiException('Google Gemini rate limit exceeded', 'rate_limited');
        }

        throw new AiException(
            'Google Gemini returned '.$status.': '.$errorBody,
            'server_error',
        );
    }
}
