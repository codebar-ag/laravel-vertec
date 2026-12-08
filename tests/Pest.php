<?php

use CodebarAg\Vertec\Tests\Live\TestCase as LiveTestCase;
use CodebarAg\Vertec\Tests\TestCase;
use Saloon\Laravel\Saloon;

uses(TestCase::class)
    ->afterEach(function () {
        Saloon::fake([]);
    })
    ->in('Core', 'Facades', 'Support');

uses(LiveTestCase::class)->in('Live');
