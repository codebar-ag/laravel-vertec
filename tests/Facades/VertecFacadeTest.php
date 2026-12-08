<?php

use CodebarAg\Vertec\Facades\Vertec;
use CodebarAg\Vertec\VertecConnector;

it('resolves to VertecConnector', function () {
    expect(Vertec::getFacadeRoot())->toBeInstanceOf(VertecConnector::class);
});
