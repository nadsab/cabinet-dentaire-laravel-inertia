<?php

namespace App\Providers;

use App\Models\Avis;
use App\Models\HistoriqueSoin;
use App\Models\Indisponibilite;
use App\Models\NotificationSms;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\Rendezvous;
use App\Policies\AvisPolicy;
use App\Policies\HistoriqueSoinPolicy;
use App\Policies\IndisponibilitePolicy;
use App\Policies\NotificationSmsPolicy;
use App\Policies\OrdonnancePolicy;
use App\Policies\PatientPolicy;
use App\Policies\RendezvousPolicy;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        JsonResource::withoutWrapping();

        Gate::policy(Avis::class, AvisPolicy::class);
        Gate::policy(HistoriqueSoin::class, HistoriqueSoinPolicy::class);
        Gate::policy(Indisponibilite::class, IndisponibilitePolicy::class);
        Gate::policy(NotificationSms::class, NotificationSmsPolicy::class);
        Gate::policy(Ordonnance::class, OrdonnancePolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Rendezvous::class, RendezvousPolicy::class);
    }
}
