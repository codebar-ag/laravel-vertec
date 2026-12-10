<?php

declare(strict_types=1);

namespace CodebarAg\Vertec;

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\Responses\Users\UserResponse;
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

    public function getAbsences(?GetAbsencesDto $filter = null): AbsenceResponse
    {
        return AbsenceResponse::collectionFromResponse(
            $this->send(new GetAbsencesRequest($filter ?? new GetAbsencesDto))
        );
    }

    public function getUsers(?GetUsersDto $filter = null): UserResponse
    {
        return UserResponse::collectionFromResponse(
            $this->send(new GetUsersRequest($filter ?? new GetUsersDto))
        );
    }

    public function getProjects(?GetProjectsDto $filter = null): ProjectResponse
    {
        return ProjectResponse::collectionFromResponse(
            $this->send(new GetProjectsRequest($filter ?? new GetProjectsDto))
        );
    }
}
