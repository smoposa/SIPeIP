<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

// PND
use App\Repositories\Contracts\PndRepositoryInterface;
use App\Repositories\Eloquent\PndRepository;

// ODS
use App\Repositories\Contracts\OdsRepositoryInterface;
use App\Repositories\Eloquent\OdsRepository;

// Roles
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Eloquent\RoleRepository;

// Entidades
use App\Repositories\Contracts\EntidadRepositoryInterface;
use App\Repositories\Eloquent\EntidadRepository;

// Usuarios
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\UserRepository;

// Planes
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Repositories\Eloquent\PlanRepository;

// Objetivos
use App\Repositories\Contracts\ObjetivoRepositoryInterface;
use App\Repositories\Eloquent\ObjetivoRepository;

// Metas
use App\Repositories\Contracts\MetaRepositoryInterface;
use App\Repositories\Eloquent\MetaRepository;

// Indicadores
use App\Repositories\Contracts\IndicadorRepositoryInterface;
use App\Repositories\Eloquent\IndicadorRepository;

// Clasificación de la inversión
use App\Repositories\Contracts\ClasificacionInversionRepositoryInterface;
use App\Repositories\Eloquent\ClasificacionInversionRepository;

// Programas
use App\Repositories\Contracts\ProgramaRepositoryInterface;
use App\Repositories\Eloquent\ProgramaRepository;

// Proyectos
use App\Repositories\Contracts\ProyectoRepositoryInterface;
use App\Repositories\Eloquent\ProyectoRepository;

// Avances
use App\Repositories\Contracts\AvanceRepositoryInterface;
use App\Repositories\Eloquent\AvanceRepository;

// Presupuestos
use App\Repositories\Contracts\PresupuestoRepositoryInterface;
use App\Repositories\Eloquent\PresupuestoRepository;

// Reportes
use App\Repositories\Contracts\ReporteRepositoryInterface;
use App\Repositories\Eloquent\ReporteRepository;

// Auditoría
use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use App\Repositories\Eloquent\AuditoriaRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Registrar los repositorios de la aplicación.
     */
    public function register(): void
    {
        // Catálogos
        $this->app->bind(
            \App\Repositories\Contracts\CatalogoRepositoryInterface::class,
            \App\Repositories\Eloquent\CatalogoRepository::class
        );

        // PND
        $this->app->bind(
            PndRepositoryInterface::class,
            PndRepository::class
        );

        // ODS
        $this->app->bind(
            OdsRepositoryInterface::class,
            OdsRepository::class
        );

        // Roles
        $this->app->bind(
            RoleRepositoryInterface::class,
            RoleRepository::class
        );

        // Entidades
        $this->app->bind(
            EntidadRepositoryInterface::class,
            EntidadRepository::class
        );

        // Usuarios
        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class
        );

        // Planes
        $this->app->bind(
            PlanRepositoryInterface::class,
            PlanRepository::class
        );

        // Objetivos
        $this->app->bind(
            ObjetivoRepositoryInterface::class,
            ObjetivoRepository::class
        );

        // Metas
        $this->app->bind(
            MetaRepositoryInterface::class,
            MetaRepository::class
        );

        // Indicadores
        $this->app->bind(
            IndicadorRepositoryInterface::class,
            IndicadorRepository::class
        );

        // Clasificación de la inversión
        $this->app->bind(
            ClasificacionInversionRepositoryInterface::class,
            ClasificacionInversionRepository::class
        );

        // Programas
        $this->app->bind(
            ProgramaRepositoryInterface::class,
            ProgramaRepository::class
        );

        // Proyectos
        $this->app->bind(
            ProyectoRepositoryInterface::class,
            ProyectoRepository::class
        );

        // Avances
        $this->app->bind(
            AvanceRepositoryInterface::class,
            AvanceRepository::class
        );

        // Presupuestos
        $this->app->bind(
            PresupuestoRepositoryInterface::class,
            PresupuestoRepository::class
        );

        // Reportes
        $this->app->bind(
            ReporteRepositoryInterface::class,
            ReporteRepository::class
        );

        // Auditoría
        $this->app->bind(
            AuditoriaRepositoryInterface::class,
            AuditoriaRepository::class
        );
    }

    /**
     * Inicializar servicios de la aplicación.
     */
    public function boot(): void
    {
        //
    }
}
