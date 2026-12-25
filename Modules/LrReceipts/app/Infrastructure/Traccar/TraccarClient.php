<?php

namespace Modules\LrReceipts\Infrastructure\Traccar;

use App\Support\Net\PrivateNetworkGuard;
use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Throwable;

class TraccarClient
{
    public function enabled(): bool
    {
        return (string) config('services.traccar.api_url', '') !== ''
            && ((string) config('services.traccar.token', '') !== ''
                || (string) config('services.traccar.username', '') !== '');
    }

    /** @return array<string, mixed>|null */
    public function findDevice(string $uniqueId): ?array
    {
        $devices = $this->payload($this->send(fn (PendingRequest $request): Response => $request->get('/api/devices', ['uniqueId' => $uniqueId])));

        return isset($devices[0]) && is_array($devices[0]) ? $devices[0] : null;
    }

    /** @return array<string, mixed> */
    public function createDevice(string $uniqueId, string $name, ?string $phone): array
    {
        $existing = $this->findDevice($uniqueId);
        if ($existing !== null) {
            return $existing;
        }

        return $this->payload($this->send(fn (PendingRequest $request): Response => $request->post('/api/devices', array_filter([
            'name' => $name,
            'uniqueId' => $uniqueId,
            'phone' => $phone,
            'disabled' => false,
        ], fn (mixed $value): bool => $value !== null))));
    }

    /** @return list<array<string, mixed>> */
    public function latestPositions(): array
    {
        return $this->payload($this->send(fn (PendingRequest $request): Response => $request->get('/api/positions')));
    }

    /** @return list<array<string, mixed>> */
    public function history(int $deviceId, Carbon $from, Carbon $to, int $limit): array
    {
        return $this->payload($this->send(fn (PendingRequest $request): Response => $request->get('/api/positions', [
            'deviceId' => $deviceId,
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'limit' => $limit,
        ])));
    }

    private function send(Closure $callback): Response
    {
        try {
            return $callback($this->request());
        } catch (TraccarException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new TraccarException('Could not connect to Traccar.', 502, $exception);
        }
    }

    private function request(): PendingRequest
    {
        if (! $this->enabled()) {
            throw new TraccarException('Traccar is not configured.', 503);
        }

        $baseUrl = rtrim((string) config('services.traccar.api_url'), '/');

        try {
            if (! PrivateNetworkGuard::isExempt('traccar', $baseUrl)) {
                PrivateNetworkGuard::assertAllowed($baseUrl);
            }
        } catch (Throwable $exception) {
            throw new TraccarException('The configured Traccar API URL is not allowed.', 503, $exception);
        }

        $request = Http::baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->connectTimeout((int) config('services.traccar.connect_timeout', 5))
            ->timeout((int) config('services.traccar.timeout', 15));

        $token = (string) config('services.traccar.token', '');

        return $token !== ''
            ? $request->withToken($token)
            : $request->withBasicAuth(
                (string) config('services.traccar.username'),
                (string) config('services.traccar.password'),
            );
    }

    /** @return array<string, mixed>|list<array<string, mixed>> */
    private function payload(Response $response): array
    {
        if ($response->failed()) {
            throw new TraccarException("Traccar returned HTTP {$response->status()}.");
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new TraccarException('Traccar returned an invalid response.');
        }

        return $payload;
    }
}
