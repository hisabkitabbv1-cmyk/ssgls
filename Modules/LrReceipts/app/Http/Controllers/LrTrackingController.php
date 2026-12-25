<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Platform\Http\Controller;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\TrackingAssignmentService;
use Modules\LrReceipts\Application\TrackingDeviceService;
use Modules\LrReceipts\Application\TrackingQueryService;
use Modules\LrReceipts\Http\Requests\TrackingAssignmentRequest;
use Modules\LrReceipts\Http\Requests\TrackingDeviceRequest;
use Modules\LrReceipts\Http\Requests\TrackingHistoryRequest;
use Modules\LrReceipts\Infrastructure\Traccar\TraccarException;
use Modules\LrReceipts\Support\Abilities;

class LrTrackingController extends Controller
{
    public function __construct(
        private readonly TrackingQueryService $queries,
        private readonly TrackingDeviceService $devices,
        private readonly TrackingAssignmentService $assignments,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorizeAbility(Abilities::VIEW_TRANSPORT_TRACKING);

        return $this->handle(fn (): array => ['data' => $this->queries->live($this->company($request), $this->canManage($request))]);
    }

    public function devices(Request $request): JsonResponse
    {
        $this->authorizeAbility(Abilities::VIEW_TRANSPORT_TRACKING);
        $manage = $this->canManage($request);

        return $this->handle(fn (): array => ['data' => array_map(
            fn ($device): array => $this->devices->present($device, $manage),
            $this->devices->devices($this->company($request)),
        )]);
    }

    public function storeDevice(TrackingDeviceRequest $request): JsonResponse
    {
        $this->authorizeAbility(Abilities::MANAGE_TRANSPORT_TRACKING);

        return $this->handle(function () use ($request): array {
            $device = $this->devices->register($this->company($request), $request->validated());

            return ['data' => $this->devices->present($device, true)];
        }, 201);
    }

    public function start(TrackingAssignmentRequest $request, int $lorry): JsonResponse
    {
        $this->authorizeAbility(Abilities::MANAGE_TRANSPORT_TRACKING);

        return $this->handle(fn (): array => ['data' => $this->assignments->start(
            $this->company($request), $lorry, (int) $request->validated('device_id'), (int) $request->user()->id,
        )], 201);
    }

    public function stop(Request $request, int $lorry): JsonResponse
    {
        $this->authorizeAbility(Abilities::MANAGE_TRANSPORT_TRACKING);

        return $this->handle(fn (): array => ['data' => $this->assignments->stop(
            $this->company($request), $lorry, (int) $request->user()->id,
        )]);
    }

    public function history(TrackingHistoryRequest $request, int $lorry): JsonResponse
    {
        $this->authorizeAbility(Abilities::VIEW_TRANSPORT_TRACKING);

        return $this->handle(fn (): array => $this->queries->history(
            $this->company($request), $lorry, $request->validated('from'), $request->validated('to'),
        ));
    }

    public function showLr(Request $request, int $lr): JsonResponse
    {
        $this->authorizeAbility(Abilities::VIEW_TRANSPORT_TRACKING);

        return $this->handle(fn (): array => ['data' => $this->queries->forLr(
            $this->company($request), $lr, $this->canManage($request),
        )]);
    }

    private function company(Request $request): int
    {
        return (int) $request->header('company');
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->can(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRANSPORT_TRACKING));
    }

    private function authorizeAbility(string $ability): void
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, $ability));
    }

    private function handle(Closure $callback, int $status = 200): JsonResponse
    {
        try {
            return response()->json($callback(), $status);
        } catch (TraccarException $exception) {
            report($exception);

            return response()->json(['message' => 'The tracking service is unavailable.'], $exception->httpStatus());
        }
    }
}
