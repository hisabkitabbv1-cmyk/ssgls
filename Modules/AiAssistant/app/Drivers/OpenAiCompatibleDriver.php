<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Drivers;

use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Http;
use InvoiceShelf\Modules\Ai\Contracts\AiDriver;
use InvoiceShelf\Modules\Ai\Data\AiChatResponse;
use InvoiceShelf\Modules\Ai\Exceptions\AiException;
use Modules\AiAssistant\Support\Net\BlockedUrlException;
use Modules\AiAssistant\Support\Net\PrivateNetworkGuard;
use Psr\Http\Message\StreamInterface;
use Throwable;

/**
 * Shared client for OpenAI-compatible chat/completions and model listing APIs.
 */
abstract class OpenAiCompatibleDriver extends AiDriver
{
    protected const TIMEOUT_SECONDS = 120;

    /** Memoised, SSRF-validated base URL so we don't re-resolve DNS per request. */
    private ?string $validatedBaseUrl = null;

    abstract protected function providerName(): string;

    abstract protected function defaultBaseUrl(): string;

    public function chatCompletion(
        array $messages,
        string $model,
        array $tools = [],
        array $options = [],
    ): AiChatResponse {
        $endpoint = $this->getBaseUrl().'/chat/completions';
        $payload = $this->buildChatPayload($messages, $model, $tools, $options, stream: false);

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(static::TIMEOUT_SECONDS)
                ->acceptJson()
                ->asJson()
                ->post($endpoint, $payload);
        } catch (Throwable $e) {
            throw new AiException(
                $this->providerName().' request failed: '.$e->getMessage(),
                'server_error',
                0,
                $e,
            );
        }

        $this->throwIfUnsuccessful($response, 'request');

        return $this->parseChatResponse($response->json());
    }

    /**
     * Stream a chat completion turn over SSE, invoking $onDelta(string $chunk) as tokens arrive.
     *
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @param  callable(string): void  $onDelta
     * @param  array<string, mixed>  $options
     */
    public function chatCompletionStream(
        array $messages,
        string $model,
        array $tools,
        callable $onDelta,
        array $options = [],
    ): AiChatResponse {
        $endpoint = $this->getBaseUrl().'/chat/completions';
        $payload = $this->buildChatPayload($messages, $model, $tools, $options, stream: true);

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(static::TIMEOUT_SECONDS)
                ->accept('text/event-stream')
                ->asJson()
                ->withOptions([
                    'stream' => true,
                    'force_ip_resolve' => 'v4',
                ])
                ->post($endpoint, $payload);
        } catch (Throwable $e) {
            throw new AiException(
                $this->providerName().' request failed: '.$e->getMessage(),
                'server_error',
                0,
                $e,
            );
        }

        if ($response->failed()) {
            // Buffer error payload before inspecting status/JSON inside throwIfUnsuccessful.
            $response->body();
            $this->throwIfUnsuccessful($response, 'request');
        }

        return $this->consumeSseStream($response->toPsrResponse()->getBody(), $model, $onDelta);
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<int, array<string, mixed>>  $tools
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    protected function buildChatPayload(
        array $messages,
        string $model,
        array $tools,
        array $options,
        bool $stream,
    ): array {
        $normalizedTools = $tools !== [] ? $this->prepareToolsPayload($tools) : [];

        return array_filter([
            'model' => $model,
            'messages' => $messages,
            'tools' => $normalizedTools !== [] ? $normalizedTools : null,
            'tool_choice' => $normalizedTools !== [] ? ($options['tool_choice'] ?? 'auto') : null,
            'temperature' => $options['temperature'] ?? null,
            'max_tokens' => $options['max_tokens'] ?? null,
            'stream' => $stream ? true : null,
            'stream_options' => $stream ? ['include_usage' => true] : null,
        ], static fn ($value): bool => $value !== null);
    }

    public function textCompletion(string $prompt, string $model, array $options = []): string
    {
        $response = $this->chatCompletion(
            [['role' => 'user', 'content' => $prompt]],
            $model,
            [],
            $options,
        );

        return $response->message ?? '';
    }

    public function validateConnection(): array
    {
        $endpoint = $this->getBaseUrl().'/models';

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->acceptJson()
                ->get($endpoint);
        } catch (Throwable $e) {
            throw new AiException(
                'Unable to reach '.$this->providerName().': '.$e->getMessage(),
                'server_error',
                0,
                $e,
            );
        }

        $this->throwIfUnsuccessful($response, 'validation');

        $data = $response->json('data', []);

        return [
            'ok' => true,
            'model_count' => is_array($data) ? count($data) : 0,
        ];
    }

    public function listModels(): array
    {
        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->acceptJson()
                ->get($this->getBaseUrl().'/models');
        } catch (Throwable) {
            return [];
        }

        if (! $response->successful()) {
            return [];
        }

        $models = $response->json('data', []);

        if (! is_array($models)) {
            return [];
        }

        return array_map(
            static fn (array $m): array => [
                'value' => $m['id'] ?? '',
                'label' => $m['name'] ?? ($m['id'] ?? ''),
            ],
            $models,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $tools
     * @return array<int, array<string, mixed>>
     */
    protected function prepareToolsPayload(array $tools): array
    {
        return $tools;
    }

    protected function throwIfUnsuccessful(HttpResponse $response, string $context): void
    {
        if ($response->successful()) {
            return;
        }

        if ($response->status() === 401) {
            throw new AiException('Invalid '.$this->providerName().' API key', 'invalid_key');
        }

        if ($response->status() === 429) {
            throw new AiException($this->providerName().' rate limit exceeded', 'rate_limited');
        }

        $errorBody = $this->responseErrorBody($response);

        throw new AiException(
            $this->providerName().' returned '.$response->status().': '.$errorBody,
            'server_error',
        );
    }

    protected function responseErrorBody(HttpResponse $response): string
    {
        $message = $response->json('error.message');
        if (is_string($message) && trim($message) !== '') {
            return mb_strimwidth(trim((string) preg_replace('/\s+/', ' ', $message)), 0, 500, '…');
        }
        $body = trim($response->body());
        if ($body === '') {
            return 'No error details were provided.';
        }
        if ($body !== strip_tags($body)) {
            return 'The request was rejected by a network gateway or provider. Check outbound access and provider configuration.';
        }

        return mb_strimwidth(trim((string) preg_replace('/\s+/', ' ', $body)), 0, 500, '…');
    }

    /**
     * @param  array<string, mixed>|null  $body
     */
    protected function parseChatResponse(?array $body): AiChatResponse
    {
        $choice = $body['choices'][0] ?? [];
        $message = $choice['message'] ?? [];

        return $this->buildAiChatResponse(
            $message['content'] ?? null,
            $message['tool_calls'] ?? [],
            (string) ($choice['finish_reason'] ?? 'stop'),
            isset($body['usage']) && is_array($body['usage']) ? $body['usage'] : null,
            $body['model'] ?? null,
        );
    }

    /**
     * @param  callable(string): void  $onDelta
     */
    protected function consumeSseStream(StreamInterface $body, string $requestedModel, callable $onDelta): AiChatResponse
    {
        $buffer = '';
        $text = '';
        $hasText = false;
        $rawToolCalls = [];
        $finishReason = 'stop';
        $usageData = null;
        $responseModel = $requestedModel;

        while (! $body->eof()) {
            $chunk = $body->read(1024);
            if ($chunk === '') {
                usleep(5000);

                continue;
            }

            $buffer .= $chunk;
            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);

                if ($line === '' || ! str_starts_with($line, 'data:')) {
                    continue;
                }

                $data = trim(substr($line, 5));
                if ($data === '[DONE]') {
                    break 2;
                }

                $decoded = json_decode($data, true);
                if (! is_array($decoded)) {
                    continue;
                }

                if (isset($decoded['error'])) {
                    $errorMessage = is_array($decoded['error'])
                        ? (string) ($decoded['error']['message'] ?? json_encode($decoded['error']))
                        : (string) $decoded['error'];
                    throw new AiException($this->providerName().' stream error: '.$errorMessage, 'server_error');
                }

                if (isset($decoded['model']) && is_string($decoded['model'])) {
                    $responseModel = $decoded['model'];
                }

                if (isset($decoded['usage']) && is_array($decoded['usage'])) {
                    $usageData = $decoded['usage'];
                }

                $choice = $decoded['choices'][0] ?? null;
                if (! is_array($choice)) {
                    continue;
                }

                if (isset($choice['finish_reason']) && is_string($choice['finish_reason'])) {
                    $finishReason = $choice['finish_reason'];
                }

                $delta = $choice['delta'] ?? [];
                if (! is_array($delta)) {
                    continue;
                }

                if (isset($delta['content']) && is_string($delta['content']) && $delta['content'] !== '') {
                    $hasText = true;
                    $text .= $delta['content'];
                    $onDelta($delta['content']);
                }

                foreach ($delta['tool_calls'] ?? [] as $pos => $tc) {
                    if (! is_array($tc)) {
                        continue;
                    }

                    $idx = $this->resolveStreamToolCallIndex($rawToolCalls, $tc, (int) $pos);
                    $existing = $rawToolCalls[$idx] ?? [
                        'id' => '',
                        'type' => 'function',
                        'function' => ['name' => '', 'arguments' => ''],
                    ];

                    if (isset($tc['id']) && $tc['id'] !== '') {
                        $existing['id'] = (string) $tc['id'];
                    }
                    if (isset($tc['function']['name']) && $tc['function']['name'] !== '') {
                        $existing['function']['name'] .= (string) $tc['function']['name'];
                    }
                    if (isset($tc['function']['arguments']) && is_string($tc['function']['arguments'])) {
                        $existing['function']['arguments'] .= $tc['function']['arguments'];
                    }
                    if (isset($tc['extra_content']) && is_array($tc['extra_content'])) {
                        $existing['extra_content'] = $tc['extra_content'];
                    }

                    $rawToolCalls[$idx] = $existing;
                }
            }
        }

        // Some proxies ignore stream=true and reply with a single JSON payload instead of SSE.
        if (! $hasText && $rawToolCalls === [] && trim($buffer) !== '') {
            $fallback = json_decode(trim($buffer), true);
            if (is_array($fallback) && isset($fallback['choices'])) {
                $parsed = $this->parseChatResponse($fallback);
                if ($parsed->message !== null && $parsed->message !== '') {
                    $onDelta($parsed->message);
                }

                return $parsed;
            }
        }

        return $this->buildAiChatResponse(
            $hasText ? $text : null,
            array_values($rawToolCalls),
            $finishReason,
            $usageData,
            $responseModel,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawToolCalls
     * @param  array<string, mixed>  $tc
     */
    private function resolveStreamToolCallIndex(array $rawToolCalls, array $tc, int $position): int
    {
        if (isset($tc['index'])) {
            return (int) $tc['index'];
        }

        // Gemini omits `index` on streamed tool_calls deltas and identifies each call via `id`.
        if (isset($tc['id']) && $tc['id'] !== '') {
            foreach ($rawToolCalls as $existingIndex => $existingCall) {
                if (($existingCall['id'] ?? '') === (string) $tc['id']) {
                    return $existingIndex;
                }
            }

            return count($rawToolCalls);
        }

        return $position;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawToolCalls
     * @param  array<string, mixed>|null  $usageBody
     */
    protected function buildAiChatResponse(
        ?string $text,
        array $rawToolCalls,
        string $finishReason,
        ?array $usageBody,
        ?string $model,
    ): AiChatResponse {
        $toolCalls = [];
        foreach ($rawToolCalls as $index => $call) {
            $name = $call['function']['name'] ?? null;
            $rawArgs = $call['function']['arguments'] ?? '{}';
            $args = is_string($rawArgs) ? (json_decode($rawArgs, true) ?: []) : (array) $rawArgs;

            if ($name === null || $name === '') {
                continue;
            }

            $id = (string) ($call['id'] ?? '');
            if ($id === '') {
                $id = 'call_'.substr(md5($name.'_'.$index.'_'.json_encode($args)), 0, 12);
            }

            $entry = [
                'id' => $id,
                'name' => $name,
                'arguments' => $args,
            ];

            if (isset($call['extra_content']) && is_array($call['extra_content'])) {
                $entry['extra_content'] = $call['extra_content'];
            }

            $toolCalls[] = $entry;
        }

        $usage = [];
        if ($usageBody !== null) {
            $usage = [
                'tokens_in' => (int) ($usageBody['prompt_tokens'] ?? 0),
                'tokens_out' => (int) ($usageBody['completion_tokens'] ?? 0),
            ];
        }

        return new AiChatResponse(
            message: $text,
            toolCalls: $toolCalls,
            finishReason: $finishReason,
            usage: $usage,
            model: $model,
        );
    }

    protected function resolveConfiguredBaseUrl(): string
    {
        return (string) ($this->config['base_url'] ?? '');
    }

    protected function getBaseUrl(): string
    {
        if ($this->validatedBaseUrl !== null) {
            return $this->validatedBaseUrl;
        }

        $configured = trim($this->resolveConfiguredBaseUrl());
        $url = rtrim($configured !== '' ? $configured : $this->defaultBaseUrl(), '/');

        try {
            PrivateNetworkGuard::assertAllowed($url);
        } catch (BlockedUrlException $exception) {
            throw new AiException('Invalid AI base URL: '.$exception->getMessage(), 'invalid_base_url', 0, $exception);
        }

        return $this->validatedBaseUrl = $url;
    }
}
