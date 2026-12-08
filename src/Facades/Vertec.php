<?php

namespace CodebarAg\Vertec\Facades;

use CodebarAg\Vertec\VertecConnector;
use Illuminate\Support\Facades\Facade;

/**
 * @see VertecConnector
 *
 * @method static \CodebarAg\Vertec\Responses\Absences\AbsenceResponse getAbsences()
 * @method static \CodebarAg\Vertec\Responses\Employees\EmployeeResponse getEmployees()
 * @method static \CodebarAg\Vertec\Responses\Projects\ProjectResponse getProjects()
 */
class Vertec extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return VertecConnector::class;
    }
}
