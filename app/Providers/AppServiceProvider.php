<?php

namespace App\Providers;

use App\Services\Screening\ScreeningProvider;
use App\Services\Screening\ScreeningProviderProfile;
use App\Services\Copilot\InvestigationCopilotProvider;
use App\Services\Copilot\CopilotProviderProfile;
use App\Services\Copilot\DisabledInvestigationCopilot;
use App\Services\PlatformProviderConfiguration;
use Illuminate\Support\ServiceProvider;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InvestigationCopilotProvider::class, function ($app): InvestigationCopilotProvider {
            if (config('ai_copilot.provider') === 'disabled') {
                return $app->make(DisabledInvestigationCopilot::class);
            }

            $adapter = config('ai_copilot.adapters.' . config('ai_copilot.provider'));
            if (!is_string($adapter)
                || !class_exists($adapter)
                || !is_subclass_of($adapter, InvestigationCopilotProvider::class)) {
                throw new LogicException('No registered investigation copilot adapter exists for the configured provider.');
            }

            $instance = $app->make($adapter);
            CopilotProviderProfile::describe($instance);

            return $instance;
        });

        $this->app->bind(ScreeningProvider::class, function ($app): ScreeningProvider {
            $app->make(PlatformProviderConfiguration::class)->applyScreeningOverrides();
            $provider = config('screening.provider');

            if ($provider === 'synthetic_demo' && !$app->environment(['local', 'testing'])) {
                throw new LogicException(
                    'The synthetic screening adapter is available only in local and testing environments.'
                );
            }

            $adapter = config("screening.adapters.{$provider}");
            if (!is_string($adapter)
                || !class_exists($adapter)
                || !is_subclass_of($adapter, ScreeningProvider::class)) {
                throw new LogicException('No registered screening adapter exists for the configured provider.');
            }

            $instance = $app->make($adapter);
            ScreeningProviderProfile::describe($instance);

            return $instance;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
