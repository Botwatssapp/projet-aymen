<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domains\Orders\Events\OrderPlaced;
use App\Domains\Orders\Listeners\SendOrderConfirmation;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Policies\OrderPolicy;
use App\Domains\Reviews\Models\Review;
use App\Domains\Reviews\Policies\ReviewPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Les modèles vivant dans app/Domains, la découverte automatique des
        // policies ne s'applique pas : on les enregistre explicitement.
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Review::class, ReviewPolicy::class);

        Event::listen(OrderPlaced::class, SendOrderConfirmation::class);

        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }
}
