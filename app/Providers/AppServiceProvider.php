<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\OrderEstimation;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Policies\OrderEstimationPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ServiceOrderPolicy;
use App\Services\Midtrans\MidtransSnapGateway;
use App\Services\Midtrans\SnapGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SnapGateway::class, MidtransSnapGateway::class);
    }

    public function boot(): void
    {
        // PRD Modul 2: cegah N+1 di development & testing
        Model::preventLazyLoading(! $this->app->isProduction());

        // PRD 7.1: HTTPS di Vercel Serverless
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Blade::directive('rupiah', fn (string $e) => '<?php echo \App\Support\Format::rupiah('.$e.'); ?>');
        Blade::directive('km', fn (string $e) => '<?php echo \App\Support\Format::km('.$e.'); ?>');

        Gate::policy(ServiceOrder::class, ServiceOrderPolicy::class);
        Gate::policy(OrderEstimation::class, OrderEstimationPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
    }
}
