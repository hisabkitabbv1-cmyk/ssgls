<?php

namespace Modules\AiAssistant\Application;

use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\User;
use Carbon\Carbon;
use InvalidArgumentException;
use InvoiceShelf\Modules\Ai\Data\AiChatResponse;
use InvoiceShelf\Modules\Ai\Exceptions\AiException;
use Modules\AiAssistant\Application\CompanyData\MoneyPresenter;
use Modules\AiAssistant\Models\AiConversation;
use Modules\AiAssistant\Models\AiMessage;
use Modules\AiAssistant\Prompting\PromptLoader;
use Throwable;

/**
 * Orchestrates a single turn of the chat assistant.
 *
 * `chat()` runs non-streaming and returns the final AiMessage.
 * `chatStream()` runs the same loop while emitting SSE-friendly events
 * (`conversation`, `status`, `delta`) as tool calls and tokens progress.
 */
class AiAssistantService
{
    /** Hard cap on tool-call iterations per turn. Prevents runaway loops. */
    public const MAX_TOOL_ITERATIONS = 5;

    /** Cap on messages loaded from history to fit the model context window. */
    private const HISTORY_WINDOW = 40;

    public function __construct(
        private readonly AiConfigurationService $aiConfiguration,
        private readonly AiToolRegistry $toolRegistry,
        private readonly ?CompanyModeResolver $modeResolver = null,
        private readonly ?MoneyPresenter $money = null,
    ) {}

    /**
     * Start a new conversation for the given user in the given company.
     */
    public function startConversation(int $companyId, int $userId, ?string $firstMessage = null): AiConversation
    {
        return AiConversation::create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'title' => $firstMessage !== null ? $this->titleFromMessage($firstMessage) : null,
        ]);
    }

    /**
     * Process one user message within an existing conversation (non-streaming).
     *
     * @throws AiException When AI is disabled or the driver setup is invalid.
     */
    public function chat(AiConversation $conversation, string $userMessage): AiMessage
    {
        return $this->runChatTurn($conversation, $userMessage);
    }

    /**
     * Process one user message while streaming status and text deltas via $onEvent.
     *
     * @param  callable(string, array<string, mixed>): void  $onEvent
     *
     * @throws AiException When AI is disabled or the driver setup is invalid.
     */
    public function chatStream(AiConversation $conversation, string $userMessage, callable $onEvent): AiMessage
    {
        return $this->runChatTurn($conversation, $userMessage, $onEvent);
    }

    /**
     * @param  (callable(string, array<string, mixed>): void)|null  $onEvent
     *
     * @throws AiException
     */
    private function runChatTurn(AiConversation $conversation, string $userMessage, ?callable $onEvent = null): AiMessage
    {
        $driver = $this->aiConfiguration->makeDriver($conversation->company_id);

        if ($driver === null) {
            throw new AiException('AI is not enabled for this company', 'ai_disabled');
        }

        $resolved = $this->aiConfiguration->resolveForCompany($conversation->company_id);
        if (empty($resolved['chat_enabled'])) {
            throw new AiException('Chat is not enabled for this company', 'chat_disabled');
        }

        $model = (string) ($resolved['ai_chat_model'] ?? '');
        if ($model === '') {
            throw new AiException('No chat model configured', 'missing_model');
        }

        // Auto-title on first message and remember the model used for the thread.
        if ($conversation->title === null) {
            $conversation->title = $this->titleFromMessage($userMessage);
        }

        if ($conversation->model === null) {
            $conversation->model = $model;
        }

        // Persist the user's message first so it shows even if the LLM call fails.
        AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => AiMessage::ROLE_USER,
            'content' => $userMessage,
        ]);

        $conversation->touch();  // bump updated_at for "recent" ordering

        if ($onEvent !== null) {
            $onEvent('conversation', [
                'conversation' => $conversation->only(['id', 'title', 'model', 'updated_at']),
            ]);
        }

        $messages = $this->buildMessagesPayload($conversation);
        $tools = $this->toolRegistry->schemas($conversation->user_id, $conversation->company_id);

        for ($iteration = 0; $iteration < self::MAX_TOOL_ITERATIONS; $iteration++) {
            $streamedText = '';

            try {
                if ($onEvent !== null && method_exists($driver, 'chatCompletionStream')) {
                    $response = $driver->chatCompletionStream(
                        $messages,
                        $model,
                        $tools,
                        function (string $chunk) use ($onEvent, &$streamedText): void {
                            $streamedText .= $chunk;
                            $onEvent('delta', ['content' => $chunk]);
                        },
                    );
                } else {
                    $response = $driver->chatCompletion($messages, $model, $tools);
                    if ($onEvent !== null && ! $response->hasToolCalls() && ($response->message ?? '') !== '') {
                        $onEvent('delta', ['content' => (string) $response->message]);
                    }
                }
            } catch (AiException $e) {
                $errorText = $streamedText !== ''
                    ? $streamedText."\n\nError: {$e->getMessage()}"
                    : "Error: {$e->getMessage()}";

                if ($onEvent !== null) {
                    $onEvent('delta', [
                        'content' => $streamedText !== '' ? "\n\nError: {$e->getMessage()}" : $errorText,
                    ]);
                }

                // Persist the error as an assistant message so the UI can render it.
                return AiMessage::create([
                    'conversation_id' => $conversation->id,
                    'role' => AiMessage::ROLE_ASSISTANT,
                    'content' => $errorText,
                    'model' => $model,
                ]);
            }

            // Tool calls requested → execute each, append their results, loop.
            if ($response->hasToolCalls()) {
                if ($onEvent !== null) {
                    $onEvent('status', [
                        'message' => $this->formatToolStatus($response->toolCalls),
                    ]);
                }

                $this->persistAssistantToolCallTurn($conversation, $response, $model);
                $messages[] = $this->assistantToolCallMessage($response);

                foreach ($response->toolCalls as $call) {
                    $toolResult = $this->safelyExecuteTool(
                        name: $call['name'],
                        arguments: $call['arguments'] ?? [],
                        companyId: $conversation->company_id,
                        userId: $conversation->user_id,
                    );

                    $resultJson = json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    AiMessage::create([
                        'conversation_id' => $conversation->id,
                        'role' => AiMessage::ROLE_TOOL,
                        'content' => $resultJson,
                        'tool_call_id' => $call['id'] ?? null,
                    ]);

                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $call['id'] ?? '',
                        'content' => $resultJson,
                    ];
                }

                if ($onEvent !== null) {
                    $onEvent('status', ['message' => 'Drafting response…']);
                }

                // Loop — the LLM will receive the tool results on the next iteration.
                continue;
            }

            // Plain text response — persist and return.
            return AiMessage::create([
                'conversation_id' => $conversation->id,
                'role' => AiMessage::ROLE_ASSISTANT,
                'content' => $response->message ?? '',
                'model' => $model,
                'tokens_in' => $response->usage['tokens_in'] ?? null,
                'tokens_out' => $response->usage['tokens_out'] ?? null,
            ]);
        }

        $fallbackText = 'The assistant could not complete this request within the tool-call budget. Please try rephrasing.';
        if ($onEvent !== null) {
            $onEvent('delta', ['content' => $fallbackText]);
        }

        // Exceeded the loop cap.
        return AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => AiMessage::ROLE_ASSISTANT,
            'content' => $fallbackText,
            'model' => $model,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $toolCalls
     */
    private function formatToolStatus(array $toolCalls): string
    {
        $names = array_values(array_unique(array_filter(array_map(
            static fn (array $call): string => str_replace('_', ' ', (string) ($call['name'] ?? '')),
            $toolCalls,
        ))));

        if ($names === []) {
            return 'Running tools…';
        }

        return 'Checking '.implode(', ', array_slice($names, 0, 2)).'…';
    }

    /**
     * Build the OpenAI-format messages payload for the next LLM call.
     *
     * Starts with a fresh system prompt, then the recent message history
     * trimmed to HISTORY_WINDOW items, then the message(s) that will drive
     * the upcoming round-trip (already persisted by chat()).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildMessagesPayload(AiConversation $conversation): array
    {
        $payload = [
            [
                'role' => 'system',
                'content' => $this->buildSystemPrompt($conversation),
            ],
        ];

        $history = AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('created_at')
            ->limit(self::HISTORY_WINDOW)
            ->get()
            ->reverse()
            ->values();

        foreach ($history as $msg) {
            $payload[] = $this->formatMessageForDriver($msg);
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatMessageForDriver(AiMessage $msg): array
    {
        $base = ['role' => $msg->role];

        if ($msg->role === AiMessage::ROLE_TOOL) {
            $base['tool_call_id'] = $msg->tool_call_id ?? '';
            $base['content'] = $msg->content ?? '';

            return $base;
        }

        if ($msg->role === AiMessage::ROLE_ASSISTANT && $msg->tool_calls) {
            $base['content'] = $msg->content;
            $base['tool_calls'] = $this->formatOutgoingToolCalls($msg->tool_calls);

            return $base;
        }

        $base['content'] = $msg->content ?? '';

        return $base;
    }

    /**
     * Compose the system prompt with company context.
     *
     * The template itself lives at resources/ai/prompts/chat-system.md so
     * it can be edited without touching this class. See PromptLoader for
     * the substitution rules.
     */
    protected function buildSystemPrompt(AiConversation $conversation): string
    {
        $isTransport = ($this->modeResolver ?? new CompanyModeResolver)->isTransport($conversation->company_id);
        $template = $isTransport ? 'chat-system-transport' : 'chat-system-invoice';

        $userName = 'the current user';
        $companyName = 'the current company';

        try {
            $userName = User::query()->whereKey($conversation->user_id)->value('name') ?: $userName;
            $companyName = Company::query()->whereKey($conversation->company_id)->value('name') ?: $companyName;
        } catch (Throwable) {
        }

        $currencyMeta = ($this->money ?? new MoneyPresenter)->currencyMeta($conversation->company_id);
        $currency = trim(($currencyMeta['code'] ?? '').' '.($currencyMeta['symbol'] ?? '')) ?: 'company currency';

        return PromptLoader::load($template, [
            'user_name' => (string) $userName,
            'company_name' => (string) $companyName,
            'currency' => $currency,
            'today' => Carbon::now()->toDateString(),
        ]);
    }

    /**
     * Persist the assistant's tool_calls-turn message (the one that requested tools).
     */
    protected function persistAssistantToolCallTurn(
        AiConversation $conversation,
        AiChatResponse $response,
        string $model,
    ): void {
        AiMessage::create([
            'conversation_id' => $conversation->id,
            'role' => AiMessage::ROLE_ASSISTANT,
            'content' => $response->message,  // usually null on a tool_calls turn
            'tool_calls' => $response->toolCalls,
            'model' => $model,
            'tokens_in' => $response->usage['tokens_in'] ?? null,
            'tokens_out' => $response->usage['tokens_out'] ?? null,
        ]);
    }

    /**
     * Format the assistant tool-call turn for the NEXT driver call, in OpenAI format.
     *
     * @return array<string, mixed>
     */
    protected function assistantToolCallMessage(AiChatResponse $response): array
    {
        return [
            'role' => 'assistant',
            'content' => $response->message,
            'tool_calls' => $this->formatOutgoingToolCalls($response->toolCalls),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $toolCalls
     * @return list<array<string, mixed>>
     */
    private function formatOutgoingToolCalls(array $toolCalls): array
    {
        return array_map(static function (array $call): array {
            $args = $call['arguments'] ?? [];
            $encodedArgs = $args === []
                ? '{}'
                : json_encode($args, JSON_UNESCAPED_UNICODE);

            $formatted = [
                'id' => $call['id'] ?? '',
                'type' => 'function',
                'function' => [
                    'name' => $call['name'] ?? '',
                    'arguments' => $encodedArgs,
                ],
            ];

            if (isset($call['extra_content']) && is_array($call['extra_content'])) {
                $formatted['extra_content'] = $call['extra_content'];
            }

            return $formatted;
        }, $toolCalls);
    }

    /**
     * Call a tool and trap any exception — we want tool failures to be visible
     * to the LLM as structured errors, not to crash the whole turn.
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function safelyExecuteTool(
        string $name,
        array $arguments,
        int $companyId,
        int $userId,
    ): mixed {
        try {
            return $this->toolRegistry->execute($name, $arguments, $companyId, $userId);
        } catch (InvalidArgumentException $e) {
            return ['error' => 'unknown_tool', 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            return ['error' => 'tool_execution_failed', 'message' => $e->getMessage()];
        }
    }

    /**
     * Derive a short conversation title from the first user message.
     */
    protected function titleFromMessage(string $message): string
    {
        $trimmed = trim(preg_replace('/\s+/', ' ', $message) ?? '');
        if (mb_strlen($trimmed) <= 60) {
            return $trimmed;
        }

        return rtrim(mb_substr($trimmed, 0, 57)).'...';
    }
}
