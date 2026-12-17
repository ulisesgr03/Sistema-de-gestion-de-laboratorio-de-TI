<?php

namespace App\Providers;

use App\Support\CatalogoLaboratorios;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        View::composer(['layouts.*', 'public.*', 'private.*', 'partials.estructura-bm-3d', 'partials.bm-interactivo'], function ($view) {
            $data = $view->getData();
            if (!isset($data['institutionName'])) {
                $viewName = $view->name();
                $isPrivateView = str_starts_with($viewName, 'private.') || $viewName === 'layouts.private';

                $view->with('institutionName', config('app.institution_name', 'Gestión de Laboratorios'));
                $view->with('institutionFull', config('app.institution_full', 'Gestión de Laboratorios · Ingeniería en Sistemas'));
                $view->with('bmLabs', $isPrivateView ? CatalogoLaboratorios::resumenSalasLigero() : CatalogoLaboratorios::laboratorios());
                $view->with('bmTotales', CatalogoLaboratorios::totales());
                $view->with('bmLabsJs', CatalogoLaboratorios::paraJsLigero());
                $view->with('bmSoftwareJs', []);
                $view->with('bmBloquesHoraJs', CatalogoLaboratorios::bloquesHorarios());
                $view->with('bmDiasEscolaresJs', CatalogoLaboratorios::diasEscolares());
            }
        });
    }
}
