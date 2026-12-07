<?php

namespace App\Providers;

use App\Repositories\Contracts\AsistenciaRepositoryInterface;
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use App\Repositories\Contracts\CajaRepositoryInterface;
use App\Repositories\Contracts\CatalogoPublicoRepositoryInterface;
use App\Repositories\Contracts\ClienteRepositoryInterface;
use App\Repositories\Contracts\ComercialRepositoryInterface;
use App\Repositories\Contracts\FidelizacionRepositoryInterface;
use App\Repositories\Contracts\MembresiaRepositoryInterface;
use App\Repositories\Contracts\PlanBeneficioRepositoryInterface;
use App\Repositories\Contracts\PortalClienteRepositoryInterface;
use App\Repositories\Contracts\UsuarioRepositoryInterface;
use App\Repositories\Eloquent\EloquentAsistenciaRepository;
use App\Repositories\Eloquent\EloquentAuditoriaRepository;
use App\Repositories\Eloquent\EloquentCajaRepository;
use App\Repositories\Eloquent\EloquentCatalogoPublicoRepository;
use App\Repositories\Eloquent\EloquentClienteRepository;
use App\Repositories\Eloquent\EloquentComercialRepository;
use App\Repositories\Eloquent\EloquentFidelizacionRepository;
use App\Repositories\Eloquent\EloquentMembresiaRepository;
use App\Repositories\Eloquent\EloquentPlanBeneficioRepository;
use App\Repositories\Eloquent\EloquentPortalClienteRepository;
use App\Repositories\Eloquent\EloquentUsuarioRepository;
use Illuminate\Support\ServiceProvider;
use App\Mail\Transports\BrevoTransport;
use Illuminate\Support\Facades\Mail;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $bindings = [
            UsuarioRepositoryInterface::class => EloquentUsuarioRepository::class,
            CatalogoPublicoRepositoryInterface::class => EloquentCatalogoPublicoRepository::class,
            ClienteRepositoryInterface::class => EloquentClienteRepository::class,
            PlanBeneficioRepositoryInterface::class => EloquentPlanBeneficioRepository::class,
            MembresiaRepositoryInterface::class => EloquentMembresiaRepository::class,
            ComercialRepositoryInterface::class => EloquentComercialRepository::class,
            CajaRepositoryInterface::class => EloquentCajaRepository::class,
            FidelizacionRepositoryInterface::class => EloquentFidelizacionRepository::class,
            AsistenciaRepositoryInterface::class => EloquentAsistenciaRepository::class,
            PortalClienteRepositoryInterface::class => EloquentPortalClienteRepository::class,
            AuditoriaRepositoryInterface::class => EloquentAuditoriaRepository::class,
        ];

        foreach ($bindings as $contract => $implementation) {
            $this->app->bind($contract, $implementation);
        }
    }

    public function boot(): void
    {
        Mail::extend('brevo', function (): BrevoTransport {
            return new BrevoTransport((string) config('services.brevo.key'));
        });
    }
}
