<?php

namespace App\Domains\Accounts\Http\Controllers\Admin;

use App\Domains\Accounts\Application\CompanyService;
use App\Domains\Accounts\Contracts\CompanyAddressWriter;
use App\Domains\Accounts\Http\Requests\AdminCompanyUpdateRequest;
use App\Domains\Accounts\Http\Requests\CompaniesRequest;
use App\Domains\Accounts\Http\Resources\CompanyResource;
use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Accounts\Models\RolePreset;
use App\Platform\Http\Controller;
use App\Support\Modules\ModuleSwitch;
use App\Support\SafeOrderBy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Silber\Bouncer\Database\Role;

class CompaniesController extends Controller
{
    public function __construct(
        private readonly CompanyService $companyService,
        private readonly CompanyAddressWriter $companyAddressWriter,
    ) {}

    public function index(Request $request)
    {
        $companies = Company::query()
            ->with(['owner', 'address'])
            ->when($request->has('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->search.'%');
            })
            ->when($request->has('orderByField') && $request->has('orderBy'), function ($query) use ($request) {
                SafeOrderBy::apply($query, $request->orderByField, $request->orderBy, 'name');
            }, function ($query) {
                $query->orderBy('name', 'asc');
            })
            ->paginate($request->input('limit', 10));

        return CompanyResource::collection($companies);
    }

    public function show(Company $company)
    {
        $company->load(['owner', 'address']);

        return new CompanyResource($company);
    }

    public function update(AdminCompanyUpdateRequest $request, Company $company)
    {
        $company->update([
            'name' => $request->name,
            'vat_id' => $request->vat_id,
            'tax_id' => $request->tax_id,
            'owner_id' => $request->owner_id,
        ]);

        if ($request->has('address')) {
            $this->companyAddressWriter->upsert($company, $request->validated('address'));
        }

        $company->load(['owner', 'address']);

        return new CompanyResource($company);
    }

    /**
     * HisabKitab feature — the per-company module state for the
     * Administration → Companies edit page. The master switch is a
     * provisioning decision the super admin makes per company; company
     * members cannot flip it from their own settings.
     *
     * The switch has two sides: Transport (the HisabKitab transport suite on
     * top of vanilla InvoiceShelf) and Invoice (exact vanilla InvoiceShelf,
     * HisabKitabb naming only). It is stored as the module opt-out setting;
     * absent setting means Transport.
     */
    public function modules(Company $company): JsonResponse
    {
        return response()->json([
            'data' => [
                'lr_receipts' => ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $company->id),
            ],
        ]);
    }

    public function updateModules(Request $request, Company $company): JsonResponse
    {
        $data = $request->validate([
            'lr_receipts' => ['required', 'boolean'],
        ]);

        // HisabKitab feature — the transport side of the switch only. The
        // vanilla side (the Invoice side) writes nothing: vanilla InvoiceShelf
        // behavior is what the code does when the module is opted out, so
        // there is nothing to store for it.
        CompanySetting::setSettings([
            'module_lr_receipts' => $data['lr_receipts'] ? 'YES' : 'NO',
        ], $company->id);

        return $this->modules($company);
    }

    public function store(CompaniesRequest $request)
    {
        $this->authorize('create company');

        $company = $this->companyService->createFor(
            $request->user(),
            $request->getCompanyPayload(),
            (int) $request->validated('currency'),
        );

        if ($request->address) {
            $this->companyAddressWriter->upsert($company, $request->validated('address'));
        }

        return new CompanyResource($company);
    }

    public function destroy(Request $request)
    {
        $company = Company::query()->find($request->header('company'));

        $this->authorize('delete company', $company);

        if ($company->name !== $request->input('name')) {
            return respondJson(
                'company_name_must_match_with_given_name',
                'Company name must match with given name'
            );
        }

        $this->companyService->delete($company);

        return response()->json([
            'success' => true,
        ]);
    }

    public function userCompanies(Request $request)
    {
        return CompanyResource::collection($request->user()->companies);
    }

    /**
     * The roles a user can hold in a company, for the super administrator's
     * membership picker: Owner, then the presets, then the company's own.
     */
    public function roles(Company $company): JsonResponse
    {
        $roles = Role::query()->withoutGlobalScopes()
            ->where('scope', $company->id)
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'title' => $role->title ?? $role->name,
                'preset' => RolePreset::keyFromRoleName($role->name),
            ])
            ->sortBy(fn (array $role) => [
                $role['preset'] === RolePreset::OWNER ? 0 : ($role['preset'] !== null ? 1 : 2),
                mb_strtolower($role['title']),
            ])
            ->values();

        return response()->json(['data' => $roles]);
    }
}
