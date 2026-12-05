<?php

namespace Modules\AiAssistant\Drivers;

/**
 * OpenRouter driver.
 *
 * Endpoint: POST {base_url}/chat/completions (OpenAI format)
 * Auth:     Bearer token in Authorization header
 */
class OpenRouterDriver extends OpenAiCompatibleDriver
{
    protected const DEFAULT_BASE_URL = 'https://openrouter.ai/api/v1';

    protected function providerName(): string
    {
        return 'OpenRouter';
    }

    protected function defaultBaseUrl(): string
    {
        return self::DEFAULT_BASE_URL;
    }
}
