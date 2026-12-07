<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Vite;
use Tests\Concerns\VaciaLaBaseDeDatos;

abstract class TestCase extends BaseTestCase
{
    use VaciaLaBaseDeDatos;

    protected function setUp(): void
    {
        parent::setUp();

        // Las vistas con el layout cargan CSS y JS con @vite. En las pruebas se simula el
        // servidor de desarrollo de Vite para que no haga falta compilar (spec 017, research R7).
        Vite::useHotFile(base_path('tests/fixtures/vite.hot'));
    }
}
