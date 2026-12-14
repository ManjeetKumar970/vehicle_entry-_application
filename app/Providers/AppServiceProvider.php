<?php

namespace App\Providers;

use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\Rate;
use App\Models\User;
use App\Models\Vehicle;
use App\Policies\DeliveryOrderPolicy;
use App\Policies\ExpensePolicy;
use App\Policies\OwnerPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\RatePolicy;
use App\Policies\UserPolicy;
use App\Policies\VehiclePolicy;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Owner::class, OwnerPolicy::class);
        Gate::policy(Vehicle::class, VehiclePolicy::class);
        Gate::policy(Rate::class, RatePolicy::class);
        Gate::policy(DeliveryOrder::class, DeliveryOrderPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Expense::class, ExpensePolicy::class);

        // Admin always retains all module/action permissions, while Policies still enforce safety guards.
        Gate::before(function (User $user, string $ability) {
            if (str_contains($ability, '.') && $user->hasRole('Admin')) {
                return true;
            }

            return null;
        });

        Password::defaults(function () {
            return Password::min(8)->letters()->numbers();
        });

        // Automatically attach client IP, user agent, and active company_id to every audit log entry.
        Activity::creating(function (Activity $activity) {
            if ($activity->company_id === null) {
                $activity->company_id = TenantContext::id();
            }

            $properties = collect($activity->properties ?? []);

            if (! $properties->has('ip') && ! app()->runningInConsole()) {
                $properties->put('ip', request()->ip());
                $properties->put('user_agent', request()->userAgent());
                $activity->properties = $properties;
            }
        });
    }
}
