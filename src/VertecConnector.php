<?php

namespace CodebarAg\Vertec;

use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Requests\Employees\GetEmployeesRequest;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Responses\Employees\EmployeeResponse;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;

class VertecConnector extends Connector
{
    public function resolveBaseUrl(): string
    {
        $url = config('vertec.url');

        return is_string($url) ? rtrim($url, '/') : '';
    }

    protected function defaultAuth(): TokenAuthenticator
    {
        $token = config('vertec.api_token');

        return new TokenAuthenticator(is_string($token) ? $token : '');
    }

    public function getAbsences(): AbsenceResponse
    {
        return AbsenceResponse::collectionFromResponse(
            $this->send(new GetAbsencesRequest)
        );
    }

    public function getEmployees(): EmployeeResponse
    {
        return EmployeeResponse::collectionFromResponse(
            $this->send(new GetEmployeesRequest)
        );
    }

    public function getProjects(): ProjectResponse
    {
        return ProjectResponse::collectionFromResponse(
            $this->send(new GetProjectsRequest)
        );
    }
}
