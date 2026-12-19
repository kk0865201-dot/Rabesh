<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PartStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Models\Administrator;
use App\Models\Delivery;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Part;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    /** Customers and drivers are active at once; merchants wait for approval (FR-1.4). */
    public function register(array $data, string $locale): User
    {
        $role = Role::from($data['role']);

        return DB::transaction(function () use ($data, $role, $locale) {
            $user = $role->modelClass()::create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'city' => $data['city'],
                'locale' => $locale,
                'delivery_address' => $data['delivery_address'] ?? null,
                'store_name' => $role === Role::Merchant ? $data['store_name'] : null,
                'commercial_reg_no' => $role === Role::Merchant ? $data['commercial_reg_no'] : null,
                'is_available' => $role === Role::Driver ? true : null,
                'status' => $role === Role::Merchant ? AccountStatus::Pending : AccountStatus::Active,
            ]);
            // Acceptance of the terms (SRS 3.6).
            $this->audit->log($user, 'terms.accepted', $user);

            return $user;
        });
    }

    public function approve(Merchant $merchant, Administrator $admin): void
    {
        $this->assertPending($merchant);
        $this->setStatus($merchant, AccountStatus::Active, $admin, 'merchant.approved');
        $this->notifications->send($merchant, 'merchant_approved');
    }

    public function reject(Merchant $merchant, Administrator $admin, string $reason): void
    {
        $this->assertPending($merchant);
        $this->setStatus($merchant, AccountStatus::Suspended, $admin, 'merchant.rejected');
        $this->notifications->send($merchant, 'merchant_rejected', ['reason' => $reason]);
    }

    /** Suspending ends the user's sessions (FR-12.3). Open orders must be resolved first. */
    public function suspend(User $user, Administrator $admin, ?string $reason = null): void
    {
        if ($user->role === Role::Admin) {
            throw new ApiException('CANNOT_SUSPEND_ADMIN');
        }
        if ($user->role === Role::Merchant && $this->hasOpenOrders($user)) {
            throw new ApiException('MERCHANT_HAS_OPEN_ORDERS');
        }
        if ($user->role === Role::Driver && $this->carriesParts($user)) {
            throw new ApiException('DRIVER_HAS_ACTIVE_DELIVERY');
        }
        DB::transaction(function () use ($user, $admin, $reason) {
            $this->setStatus($user, AccountStatus::Suspended, $admin, 'user.suspended');
            $user->tokens()->delete();
            if ($reason) {
                $this->notifications->send($user, 'account_suspended', ['reason' => $reason]);
            }
        });
    }

    public function reinstate(User $user, Administrator $admin): void
    {
        $this->setStatus($user, AccountStatus::Active, $admin, 'user.reinstated');
    }

    public function suspendListing(Part $part, Administrator $admin, ?string $reason = null): void
    {
        if ($part->status !== PartStatus::Published) {
            throw new ApiException('PART_UNAVAILABLE');
        }
        $part->update(['status' => PartStatus::Suspended]);
        $this->audit->log($admin, 'listing.suspended', $part);
        if ($reason) {
            $this->notifications->send($part->merchant, 'listing_suspended', ['name' => $part->name, 'reason' => $reason]);
        }
    }

    public function reinstateListing(Part $part, Administrator $admin): void
    {
        if ($part->status !== PartStatus::Suspended) {
            throw new ApiException('PART_UNAVAILABLE');
        }
        $part->update(['status' => PartStatus::Published]);
        $this->audit->log($admin, 'listing.reinstated', $part);
    }

    /** Personal data is removed; order records stay (plan, assumption A7). */
    public function delete(User $user): void
    {
        if ($this->hasOpenOrders($user)) {
            throw new ApiException('ACCOUNT_HAS_OPEN_ORDERS');
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->forceFill([
                'name' => 'Deleted user',
                'phone' => 'deleted-'.$user->id,
                'delivery_address' => null,
                'device_token' => null,
            ])->save();
            $user->delete();
        });
    }

    private function hasOpenOrders(User $user): bool
    {
        $open = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::open());

        return Order::query()->whereIn('status', $open)
            ->where(fn ($q) => $q->where('customer_id', $user->id)
                ->orWhere('merchant_id', $user->id)
                ->orWhereHas('delivery', fn ($d) => $d->where('driver_id', $user->id)))
            ->exists();
    }

    private function assertPending(User $user): void
    {
        if ($user->status !== AccountStatus::Pending) {
            throw new ApiException('NOT_PENDING_MERCHANT');
        }
    }

    /** A collected part must be delivered or returned before the driver can be suspended. */
    private function carriesParts(User $driver): bool
    {
        return Delivery::where('driver_id', $driver->id)
            ->whereIn('status', [DeliveryStatus::OutForDelivery->value, DeliveryStatus::FailedAttempt->value])
            ->exists();
    }

    private function setStatus(User $user, AccountStatus $status, Administrator $admin, string $action): void
    {
        $user->update(['status' => $status]);
        $this->audit->log($admin, $action, $user);
    }
}
