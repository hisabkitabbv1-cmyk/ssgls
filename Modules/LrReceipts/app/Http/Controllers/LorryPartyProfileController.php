<?php

namespace Modules\LrReceipts\Http\Controllers;

use App\Domains\Accounts\Models\Company;
use App\Domains\Contacts\Models\Customer;
use App\Domains\Money\Models\Currency;
use App\Platform\Http\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvoiceShelf\Modules\Registry;
use Modules\LrReceipts\Http\Requests\LorryPartyProfileRequest;
use Modules\LrReceipts\Support\Abilities;

/**
 * Hisabkitabb feature v1 changes — serves the lorry party profiles the
 * challan form auto-fills the Owner, Driver, and Broker details from.
 * Each profile is (or becomes) a real customer of the company: the
 * statement, the customer page and every customer picker read customers,
 * so the party card fields live here while the party itself lives there.
 */
class LorryPartyProfileController extends Controller
{
    /**
     * List the company's party profiles, optionally narrowed to one customer
     * and one party kind (`owner`, `driver`, or `broker`).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::VIEW_PARTY_PROFILES));

        $query = DB::table('tr_lorry_party_profiles')
            ->where('company_id', (int) $request->header('company'))
            ->orderBy('name');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->input('customer_id'));
        }

        if ($request->filled('type')) {
            $query->where(DB::raw('lower(type)'), strtolower((string) $request->input('type')));
        }

        return response()->json([
            'data' => $query->get([
                'id',
                'customer_id',
                'type',
                'code',
                'name',
                'address',
                'phone',
                'pan_number',
                'bank_account_no',
                'licence_no',
                'licence_date',
                'licence_issued_by',
                'rto_address',
                'valid_up_to',
                'advice_date',
            ]),
        ]);
    }

    // HisabKitab feature — create a party profile. The party is (or becomes)
    // a real customer: when no customer is linked, one is created from the
    // form's name and phone with the company's currency, so the statement,
    // the customer page and the customer pickers all work off that record.
    public function store(LorryPartyProfileRequest $request): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_PARTY_PROFILES));

        return response()->json([
            'data' => $this->saveProfile($request, $request->validated()),
        ], 201);
    }

    public function update(LorryPartyProfileRequest $request, int $profileId): JsonResponse
    {
        $this->authorize(Registry::abilityId(Abilities::SLUG, Abilities::MANAGE_PARTY_PROFILES));

        $existing = DB::table('tr_lorry_party_profiles')
            ->where('company_id', (int) $request->header('company'))
            ->find($profileId);

        abort_unless((bool) $existing, 404);

        return response()->json([
            'data' => $this->saveProfile($request, $request->validated(), $existing),
        ]);
    }

    /**
     * The validated form fields, trimmed down to the profile table's columns.
     */
    private function profileColumns(array $validated): array
    {
        return collect($validated)->only([
            'type',
            'code',
            'name',
            'address',
            'phone',
            'alternate_phone',
            'pan_number',
            'gstin',
            'bank_name',
            'bank_account_holder_name',
            'bank_account_no',
            'ifsc_code',
            'upi_id',
            'licence_no',
            'licence_date',
            'licence_issued_by',
            'rto_address',
            'valid_up_to',
            'advice_no',
            'advice_date',
            'place',
            'status',
            'notes',
            'customer_id',
        ])->all();
    }

    /**
     * Persist the profile and resolve (or create) the customer behind it.
     */
    private function saveProfile(Request $request, array $validated, ?object $existing = null): object
    {
        $companyId = (int) $request->header('company');

        $data = $this->profileColumns($validated);

        $data['type'] = strtoupper($data['type']);
        $data['company_id'] = $companyId;

        $customer = null;

        if (! empty($data['customer_id'])) {
            $customer = Customer::query()
                ->where('company_id', $companyId)
                ->find($data['customer_id']);
        } elseif ($existing?->customer_id) {
            $customer = Customer::query()
                ->where('company_id', $companyId)
                ->find($existing->customer_id);
        }

        if (! $customer) {
            $customer = Customer::create([
                'company_id' => $companyId,
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'currency_id' => Company::query()->findOrFail($companyId)->currency_id
                    ?? Currency::query()->orderBy('id')->value('id'),
            ]);
        }

        $data['customer_id'] = $customer->id;

        if ($existing) {
            DB::table('tr_lorry_party_profiles')->where('id', $existing->id)->update($data);

            $profileId = $existing->id;
        } else {
            $data['created_at'] = now();
            $data['updated_at'] = now();

            $profileId = DB::table('tr_lorry_party_profiles')->insertGetId($data);
        }

        return DB::table('tr_lorry_party_profiles')->find($profileId);
    }
}
