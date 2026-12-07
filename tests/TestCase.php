<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les tests ne contactent jamais un service externe (météo) : chaque test qui en a besoin le simule.
        Http::preventStrayRequests();
    }
}
