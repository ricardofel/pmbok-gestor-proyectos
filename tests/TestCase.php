<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\VaciaLaBaseDeDatos;

abstract class TestCase extends BaseTestCase
{
    use VaciaLaBaseDeDatos;
}
