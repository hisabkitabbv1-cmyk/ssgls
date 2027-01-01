<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Http\Controller;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\DeliveryService;
use Modules\LrReceipts\Application\TransferService;
use Modules\LrReceipts\Http\Requests\DeliveryRequest;
use Modules\LrReceipts\Http\Requests\TransferRequest;
use Modules\LrReceipts\Models\DeliveryEvent;
use Modules\LrReceipts\Models\JourneyLeg;
use Modules\LrReceipts\Models\TripStop;
use Modules\LrReceipts\Support\Abilities;
use Modules\LrReceipts\Transformers\DeliveryEventResource;
use Modules\LrReceipts\Transformers\JourneyLegResource;
use Modules\LrReceipts\Transformers\TripStopResource;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveries,
        private readonly TransferService $transfers,
    ) {}

    public function arrive(Request $request, int $stop): TripStopResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::RECORD_DELIVERY));
        $stop = TripStop::query()->forCompany((int) $request->header('company'))->findOrFail($stop);

        return new TripStopResource($this->deliveries->arrive($stop, $request->user()->id));
    }

    public function record(DeliveryRequest $request, int $leg): DeliveryEventResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::RECORD_DELIVERY));
        $leg = JourneyLeg::query()->forCompany((int) $request->header('company'))->findOrFail($leg);
        abort_unless($request->validated('outcome') === DeliveryEvent::DELIVERED, 422, 'Use the exception endpoint for this outcome.');

        return new DeliveryEventResource($this->deliveries->record($leg, $request->validated(), $request->user()->id));
    }

    public function exception(DeliveryRequest $request, int $leg): DeliveryEventResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::RECORD_DELIVERY));
        $leg = JourneyLeg::query()->forCompany((int) $request->header('company'))->findOrFail($leg);
        abort_unless($request->validated('outcome') !== DeliveryEvent::DELIVERED, 422, 'Use the delivery endpoint for delivery.');

        return new DeliveryEventResource($this->deliveries->record($leg, $request->validated(), $request->user()->id));
    }

    public function bulk(DeliveryRequest $request, int $stop)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::RECORD_DELIVERY));
        $stop = TripStop::query()->forCompany((int) $request->header('company'))->findOrFail($stop);

        return DeliveryEventResource::collection($this->deliveries->bulk($stop, $request->validated(), $request->user()->id));
    }

    public function journey(Request $request, int $lr)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));
        $legs = JourneyLeg::query()->forCompany((int) $request->header('company'))->where('lr_invoice_id', $lr)
            ->with(['lr.customer', 'lr.consigneeCustomer', 'lr.items', 'deliveryEvents'])->orderBy('leg_sequence')->get();

        return JourneyLegResource::collection($legs);
    }

    public function transfer(TransferRequest $request, int $lr): JourneyLegResource
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRANSFERS));
        $lr = Invoice::query()->where('company_id', (int) $request->header('company'))
            ->where('type', Invoice::TYPE_LR_RECEIPT)->findOrFail($lr);
        $leg = $this->transfers->transfer($lr, $request->validated(), $request->user()->id);

        return new JourneyLegResource($leg->load(['lr.customer', 'lr.consigneeCustomer', 'lr.items', 'deliveryEvents']));
    }
}
