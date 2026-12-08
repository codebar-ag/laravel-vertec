<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Facades;

use CodebarAg\Vertec\VertecConnector;
use Illuminate\Support\Facades\Facade;

/**
 * @see VertecConnector
 *
 * @method static \CodebarAg\Vertec\Responses\Absences\AbsenceResponse getAbsences(?\CodebarAg\Vertec\Dto\Absences\GetAbsencesDto $filter = null)
 * @method static \CodebarAg\Vertec\Responses\Employees\EmployeeResponse getEmployees(?\CodebarAg\Vertec\Dto\Employees\GetEmployeesDto $filter = null)
 * @method static \CodebarAg\Vertec\Responses\Projects\ProjectResponse getProjects(?\CodebarAg\Vertec\Dto\Projects\GetProjectsDto $filter = null)
 */
class Vertec extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return VertecConnector::class;
    }
}
