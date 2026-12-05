<?php

declare(strict_types=1);

namespace Modules\AiAssistant\Http\Company;

use InvoiceShelf\Modules\Ai\Exceptions\AiException;
use Modules\AiAssistant\Application\AiAssistantService;
use Modules\AiAssistant\Http\ModuleController;
use Modules\AiAssistant\Http\Requests\ChatRequest;
use Modules\AiAssistant\Models\AiConversation;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ChatStreamController extends ModuleController
{
    public function __construct(private readonly AiAssistantService $assistant) {}

    public function __invoke(ChatRequest $request): StreamedResponse
    {
        $this->authorizeAbility('use ai');
        $values = $request->validated();
        $companyId = (int) $request->header('company');
        $userId = (int) $request->user()->getAuthIdentifier();
        $conversation = $this->conversation(
            $values['conversation_id'] ?? null,
            $companyId,
            $userId,
            $values['message'],
        );

        return response()->stream(function () use ($conversation, $values): void {
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }

            while (ob_get_level() > 0) {
                @ob_end_flush();
            }

            $sendEvent = static function (string $event, array $data): void {
                if (connection_aborted() === 1) {
                    return;
                }

                echo 'event: '.$event."\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n";

                if (ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            };

            try {
                $message = $this->assistant->chatStream($conversation, $values['message'], $sendEvent);
                $conversation->refresh();

                $sendEvent('done', [
                    'conversation' => $conversation->only(['id', 'title', 'model', 'updated_at']),
                    'message' => $message->only(['id', 'role', 'content', 'created_at']),
                ]);
            } catch (AiException $exception) {
                $sendEvent('error', [
                    'error' => $exception->errorKey,
                    'message' => $exception->getMessage(),
                ]);
            } catch (Throwable $exception) {
                report($exception);
                $sendEvent('error', [
                    'error' => 'server_error',
                    'message' => 'Unable to complete response.',
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function conversation(?int $id, int $companyId, int $userId, string $message): AiConversation
    {
        $existing = $id === null
            ? null
            : AiConversation::query()
                ->whereKey($id)
                ->where('company_id', $companyId)
                ->where('user_id', $userId)
                ->first();

        return $existing ?? $this->assistant->startConversation($companyId, $userId, $message);
    }
}
