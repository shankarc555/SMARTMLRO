<?php

namespace App\Services;

use App\Services\Copilot\InvestigationCopilotProvider;
use App\Services\Copilot\CopilotProviderProfile;
use App\Services\Screening\ScreeningProvider;
use App\Services\Screening\ScreeningProviderProfile;
use Throwable;

class IntegrationProviderCatalog
{
    public function screening(): array
    {
        app(PlatformProviderConfiguration::class)->applyScreeningOverrides();
        $key = (string) config('screening.provider');
        $class = config("screening.adapters.{$key}");
        if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, ScreeningProvider::class)) {
            return ['service'=>'screening','configured'=>false,'external'=>$key !== 'synthetic_demo','key'=>$key,'version'=>null,'label'=>'Unregistered screening adapter','scope'=>'No provider adapter is registered for the configured key.'];
        }
        try {
            $provider = app($class);
            $profile = ScreeningProviderProfile::describe($provider);
            return ['service'=>'screening','configured'=>true,'ready'=>$provider->isReady(),'readiness_note'=>$provider->readinessStatement(),'external'=>$provider->key() !== 'synthetic_demo','key'=>$provider->key(),'version'=>$provider->version(),'label'=>$provider->label(),'scope'=>$profile['scope'],'categories'=>$profile['categories'],'subject_fields'=>$profile['fields']];
        } catch (Throwable) {
            return ['service'=>'screening','configured'=>false,'external'=>$key !== 'synthetic_demo','key'=>$key,'version'=>null,'label'=>'Screening adapter unavailable','scope'=>'The registered adapter could not be initialized.'];
        }
    }

    public function copilot(): array
    {
        $key = (string) config('ai_copilot.provider');
        $class = config("ai_copilot.adapters.{$key}");
        if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, InvestigationCopilotProvider::class)) {
            return ['service'=>'ai_copilot','configured'=>false,'external'=>$key !== 'disabled','key'=>$key,'version'=>null,'label'=>'Unregistered copilot adapter','scope'=>'No provider adapter is registered for the configured key.'];
        }
        try {
            $provider = app($class);
            $profile = CopilotProviderProfile::describe($provider);
            return ['service'=>'ai_copilot','configured'=>$provider->key() !== 'disabled','ready'=>$provider->isReady(),'readiness_note'=>$provider->readinessStatement(),'external'=>$provider->key() !== 'disabled','key'=>$provider->key(),'version'=>$provider->version(),'label'=>$provider->key() === 'disabled' ? 'Disabled' : $provider->key(),'scope'=>$profile['scope'],'context_fields'=>$profile['fields']];
        } catch (Throwable) {
            return ['service'=>'ai_copilot','configured'=>false,'external'=>$key !== 'disabled','key'=>$key,'version'=>null,'label'=>'Copilot adapter unavailable','scope'=>'The registered adapter could not be initialized.'];
        }
    }
}
