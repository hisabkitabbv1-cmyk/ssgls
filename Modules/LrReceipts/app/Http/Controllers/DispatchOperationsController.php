<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Accounts\Models\CompanySetting;
use App\Platform\Http\Controller;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Application\DispatchBoardQuery;
use Modules\LrReceipts\Application\EligibleLrQuery;
use Modules\LrReceipts\Http\Requests\DispatchBoardRequest;
use Modules\LrReceipts\Http\Requests\EligibleLrRequest;
use Modules\LrReceipts\Support\Abilities;
use Modules\LrReceipts\Transformers\DispatchCardResource;
use Modules\LrReceipts\Transformers\EligibleLrResource;

class DispatchOperationsController extends Controller
{
    public function board(DispatchBoardRequest $request, DispatchBoardQuery $query)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD));
        $period = $request->boolean('all_dates') ? null : $request->reportingPeriod(
            CompanySetting::getSetting('fiscal_year', (int) $request->header('company')),
        );
        $result = $query->index((int) $request->header('company'), $request->validated(), $period);

        return DispatchCardResource::collection($result['cards'])->additional([
            'meta' => array_merge($result['paginator']->toArray(), [
                'summary' => $result['summary'],
                'period' => $period === null ? null : ['from' => $period->from(), 'to' => $period->to()],
            ]),
        ]);
    }

    public function eligible(EligibleLrRequest $request, EligibleLrQuery $query)
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_TRIPS));

        return EligibleLrResource::collection($query->paginate((int) $request->header('company'), $request->validated()));
    }
}
