<?php

namespace App\Platform\Audit\Application;

use App\Domains\Accounts\Models\User;
use App\Domains\Contacts\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditContext
{
    private ?string $correlationId = null;

    /** @return array{type: string, id: int|null, name: string|null} */
    public function actor(): array
    {
        $actor = Auth::user();

        if ($actor instanceof User) {
            return ['type' => 'user', 'id' => (int) $actor->id, 'name' => $actor->name];
        }

        if ($actor instanceof Customer) {
            return ['type' => 'customer', 'id' => (int) $actor->id, 'name' => $actor->name];
        }

        $customer = Auth::guard('customer')->user();

        if ($customer instanceof Customer) {
            return ['type' => 'customer', 'id' => (int) $customer->id, 'name' => $customer->name];
        }

        return ['type' => 'system', 'id' => null, 'name' => 'System'];
    }

    public function source(): string
    {
        if (request()->is('mcp*') || Auth::getDefaultDriver() === 'oauth') {
            return 'mcp';
        }

        if (request()->is('api/v1/*/customer*') || request()->is('customer*')) {
            return 'customer.portal';
        }

        if (request()->is('api/*')) {
            return 'api.v1';
        }

        return app()->runningInConsole() ? 'console' : 'web.admin';
    }

    public function correlationId(): string
    {
        if ($this->correlationId !== null) {
            return $this->correlationId;
        }

        $supplied = request()->header('X-Request-ID');
        $this->correlationId = is_string($supplied) && Str::isUuid($supplied)
            ? $supplied
            : (string) Str::uuid();

        return $this->correlationId;
    }
}
