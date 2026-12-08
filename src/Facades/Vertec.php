<?php

namespace CodebarAg\Vertec\Facades;

use CodebarAg\Vertec\VertecConnector;
use Illuminate\Support\Facades\Facade;

/**
 * @see VertecConnector
 */
class Vertec extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return VertecConnector::class;
    }
}
