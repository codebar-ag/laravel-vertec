<?php

namespace CodebarAg\Vertec;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class VertecServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-vertec')
            ->hasConfigFile('vertec');
    }

    public function registeringPackage(): void
    {
        $this->app->bind(VertecConnector::class, function () {
            return new VertecConnector;
        });
    }
}
