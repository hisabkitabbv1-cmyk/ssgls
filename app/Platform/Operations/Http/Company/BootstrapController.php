<?php

namespace App\Platform\Operations\Http\Company;

use App\Domains\Accounts\Application\MemberVisibleSettings;
use App\Domains\Accounts\Http\Resources\CompanyInvitationResource;
use App\Domains\Accounts\Http\Resources\CompanyResource;
use App\Domains\Accounts\Http\Resources\UserResource;
use App\Domains\Accounts\Models\Company;
use App\Domains\Accounts\Models\CompanyInvitation;
use App\Domains\Money\Models\Currency;
use App\Platform\Announcements\Application\AnnouncementService;
use App\Platform\Http\Controller;
use App\Platform\Modules\Models\Module;
use App\Platform\Operations\Http\Concerns\GeneratesMenu;
use App\Platform\Operations\Models\Setting;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvoiceShelf\Modules\Registry as ModuleRegistry;
use Silber\Bouncer\BouncerFacade;

/**
 * The single round trip that hydrates the admin SPA on load: who is signed in,
 * which workspace they are looking at, and what navigation they may see.
 *
 * Three shapes come out of here -- platform administration, a user who belongs
 * to no company yet, and the ordinary company view -- built from one common
 * envelope so the shared keys cannot drift apart.
 */
class BootstrapController extends Controller
{
    use GeneratesMenu;

    /**
     * Every member gets this payload, so it carries no credentials; see
     * MemberVisibleSettings and Setting::SHELL_SETTINGS.
     */
    public function __construct(
        private readonly MemberVisibleSettings $memberVisibleSettings,
        private readonly AnnouncementService $announcements,
    ) {}

    /**
     * Handle the incoming request.
     *
     * @return JsonResponse
     */
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $memberships = $user->companies;

        if ($user->isSuperAdmin() && $request->has('admin_mode')) {
            return response()->json($this->administrationView($user, $memberships));
        }

        if ($memberships->isEmpty()) {
            return response()->json($this->envelope($user, Currency::first()));
        }

        return response()->json($this->companyView($request, $user, $memberships));
    }

    /**
     * Re-read the workspace named by the company header. No membership check
     * here; the SPA calls it right after it has switched companies.
     */
    public function currentCompany(Request $request)
    {
        return new CompanyResource(Company::find($request->header('company')));
    }

    /**
     * Everything every variant carries, with the company-scoped slots empty.
     * Each variant fills in the ones that apply to it.
     */
    private function envelope($user, ?Currency $currency): array
    {
        return [
            'current_user' => new UserResource($user),
            'current_user_settings' => $user->getAllSettings(),
            'current_user_abilities' => [],
            'companies' => [],
            'current_company' => null,
            'current_company_settings' => [],
            'current_company_currency' => $currency,
            'config' => config('invoiceshelf'),
            'global_settings' => Setting::getSettings(Setting::SHELL_SETTINGS),
            'main_menu' => [],
            'setting_menu' => [],
            'modules' => [],
            'pending_invitations' => CompanyInvitationResource::collection(
                $this->openInvitations($user)
            ),
            'announcements' => $this->announcements->activeFor($user, null),
        ];
    }

    /**
     * Platform administration: no workspace is selected, so the payload swaps
     * in the admin navigation and lists every company the admin belongs to.
     */
    private function administrationView($user, $memberships): array
    {
        return array_merge($this->envelope($user, Currency::first()), [
            'companies' => CompanyResource::collection($memberships),
            'main_menu' => $this->generateMenu('admin_menu', $user),
            'admin_mode' => true,
        ]);
    }

    /**
     * The ordinary view, scoped to one company.
     */
    private function companyView(Request $request, $user, $memberships): array
    {
        $company = $this->activeCompany($request, $user);

        // The owner gate on navigation entries reads the company header, and
        // the SPA's first call after login carries none: it only learns its
        // workspace from this response. The company middleware fills the
        // header in for everyone except a platform administrator (no header
        // is how admin mode announces itself), so name the workspace here,
        // where admin mode has already been ruled out, and the menus describe
        // the same company the payload does.
        $request->headers->set('company', (string) $company->id);

        // Both menus are resolved against the abilities Bouncer has cached so
        // far, i.e. before the refresh further down. Keep that order.
        // HisabKitab feature — the sidebar is upstream's menu with the module
        // entries appended; the only per-company filtering is the module
        // switch itself (Quotations belongs to the transport suite). Nothing
        // of vanilla InvoiceShelf is ever hidden.
        $mainMenu = $this->mainMenuWithModules($user);
        $settingMenu = $this->generateMenu('setting_menu', $user);

        // Every member gets this payload, so it carries no credentials: the
        // mail transport and module settings stay behind their own endpoints.
        $companySettings = $this->memberVisibleSettings->all($company->id);

        $currency = $companySettings->has('currency')
            ? Currency::find($companySettings->get('currency'))
            : Currency::first();

        BouncerFacade::refreshFor($user);

        return array_merge($this->envelope($user, $currency), [
            'current_user_abilities' => $user->getAbilities(),
            'companies' => CompanyResource::collection($memberships),
            'current_company' => new CompanyResource($company),
            'current_company_settings' => $companySettings,
            'main_menu' => $mainMenu,
            'setting_menu' => $settingMenu,
            // HisabKitab feature — the module list is per company: an
            // installed module a company has opted out of is invisible here.
            'modules' => Module::where('enabled', true)->get()
                ->filter(fn ($module) => ModuleSwitch::on($module->name, $company->id))
                ->pluck('name')
                ->values(),
            'user_menu' => $this->moduleUserMenu($company->id),
            'announcements' => $this->announcements->activeFor($user, (int) $company->id),
        ]);
    }

    /**
     * The workspace this request talks about: the one named by the company
     * header when the user is actually a member of it, their first otherwise.
     */
    private function activeCompany(Request $request, $user): ?Company
    {
        $requested = Company::find($request->header('company'));

        if ($requested && $user->hasCompany($requested->id)) {
            return $requested;
        }

        return $user->companies()->first();
    }

    /**
     * Main navigation with module-registered entries appended. They join the
     * same list so the frontend orders core and module items in one pass.
     */
    /**
     * HisabKitab feature — the sidebar entries that belong to the Transport
     * side of the master switch. Their names must match the `name` keys in
     * config/invoiceshelf.php. A company on the vanilla (Invoice) side never
     * sees them.
     */
    private const TRANSPORT_ONLY_MENU_ENTRIES = [
        'Quotations',
        'Invoice Receipts',
        'LR Receipts',
        'Lorry Receipts',
    ];

    /**
     * HisabKitab feature — the vanilla sidebar entries that belong to the
     * Invoice (InvoiceShelf) side of the master switch. Their names must
     * match the `name` keys in config/invoiceshelf.php. A company on the
     * Transport side never sees them: it runs receipts and rate-card
     * quotations only.
     */
    private const INVOICE_SIDE_MENU_ENTRIES = [
        'Invoices',
        'Estimates',
    ];

    private function mainMenuWithModules($user): array
    {
        $menu = $this->generateMenu('main_menu', $user);
        // HisabKitab feature — module entries follow the per-company switch:
        // a company that opted out of a module does not see its sidebar item.
        $companyId = request()->header('company');

        // HisabKitab feature — the transport suite's own host entries (the
        // three receipt kinds and the rate-card quotations) belong to the
        // Transport side of the switch. A company on the vanilla (Invoice)
        // side gets upstream's menu: Invoices and Estimates are never
        // filtered.
        if (! ModuleSwitch::lrReceipts((int) $companyId)) {
            $menu = array_values(array_filter(
                $menu,
                fn (array $entry): bool => ! in_array($entry['name'] ?? '', self::TRANSPORT_ONLY_MENU_ENTRIES, true)
            ));
        } else {
            // HisabKitab feature — the Transport side runs the receipt kinds
            // and the rate-card quotations; upstream's Invoices and Estimates
            // entries leave its menu the way the receipts leave the vanilla
            // one.
            $menu = array_values(array_filter(
                $menu,
                fn (array $entry): bool => ! in_array($entry['name'] ?? '', self::INVOICE_SIDE_MENU_ENTRIES, true)
            ));
        }


        foreach (ModuleRegistry::allMenu() as $slug => $entry) {
            if (! ModuleSwitch::slugOn($slug, $companyId)) {
                continue;
            }

            if (! $user->checkAccess((object) ['data' => $entry + ['owner_only' => $entry['owner_only'] ?? false]])) {
                continue;
            }

            $menu[] = [
                'title' => __($entry['title']),
                'link' => $entry['link'],
                'icon' => $entry['icon'],
                'name' => 'module-'.$slug,
                'group' => $entry['group'] ?? 'modules',
                'group_label' => $entry['group_label'] ?? 'navigation.modules',
                'priority' => $entry['priority'] ?? 100,
            ];
        }

        return $menu;
    }

    /**
     * Module entries for the account dropdown, lightest priority first.
     * HisabKitab feature — filtered by the per-company module switch.
     */
    private function moduleUserMenu($companyId = null): array
    {
        $companyId ??= request()->header('company');

        return collect(ModuleRegistry::allUserMenu())
            ->filter(fn (array $entry, string $slug) => ModuleSwitch::slugOn($slug, $companyId))
            ->map(fn (array $entry, string $slug): array => [
                ...$entry,
                'title' => __($entry['title']),
                'name' => 'module-'.$slug,
            ])
            ->sortBy('priority')
            ->values()
            ->all();
    }

    /**
     * Invitations still awaiting this user's answer, with everything the
     * frontend needs to describe them eager-loaded.
     */
    private function openInvitations($user)
    {
        return CompanyInvitation::forUser($user)
            ->pending()
            ->with(['company', 'role', 'invitedBy'])
            ->get();
    }
}
