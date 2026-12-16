<?php

declare(strict_types=1);

use CodebarAg\Vertec\Tests\Live\TestCase as LiveTestCase;
use CodebarAg\Vertec\Tests\TestCase;
use Saloon\Laravel\Saloon;

uses(TestCase::class)
    ->afterEach(function () {
        Saloon::fake([]);
    })
    ->in('Core', 'Dto', 'Exceptions', 'Facades', 'Requests', 'Responses', 'Support', 'Translations');

uses(LiveTestCase::class)->in('Live');
