<?php

namespace App\Domains\Contacts\Http\Controllers\CustomerPortal\Auth;

use App\Domains\Accounts\Models\Company;
use App\Domains\Contacts\Http\Requests\CustomerPortal\CustomerLoginRequest;
use App\Domains\Contacts\Models\Customer;
use App\Platform\Http\Controller;
use App\Support\CustomerSession;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Opens a portal session for one contact of one company.
 *
 * The company arrives as a route-bound slug, so a contact can only ever sign
 * in to the tenant whose portal they are standing in front of; the same
 * address held by a contact of another company is simply not found here.
 */
class LoginController extends Controller
{
    /**
     * Used both for an address nobody holds and for a mistyped password.
     */
    private const REJECTED_CREDENTIALS = 'The provided credentials are incorrect.';

    /**
     * Used when the contact is real but their portal switch is off.
     */
    private const PORTAL_CLOSED = 'Customer portal not available for this user.';

    /**
     * Trade a valid email or mobile number/password pair for a portal session.
     */
    public function __invoke(CustomerLoginRequest $request, Company $company)
    {
        $customer = $this->contactFor($request->login, $company);

        // Credentials are weighed before the portal switch on purpose, so a
        // caller who gets both wrong is told only that the pair was wrong.
        if ($customer === null || ! Hash::check($request->password, $customer->password)) {
            $this->refuse(self::REJECTED_CREDENTIALS);
        }

        if (! $customer->enable_portal) {
            $this->refuse(self::PORTAL_CLOSED);
        }

        auth()->guard('customer')->login($customer);
        CustomerSession::remember($customer);

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Find the contact by email or by the mobile number stored on their profile.
     * Email matching remains case-insensitive; phone matching uses the saved
     * value exactly so no phone-length or country-code rules are imposed.
     */
    private function contactFor(string $login, Company $company): ?Customer
    {
        $query = Customer::query()->where('company_id', $company->getKey());

        if (str_contains($login, '@')) {
            $query->whereRaw('LOWER(email) = ?', [strtolower($login)]);
        } else {
            $query->where('phone', $login);
        }

        return $query->first();
    }

    /**
     * Abort the attempt, pinning the reason to the login field.
     */
    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['login' => [$message]]);
    }
}
