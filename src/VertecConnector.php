<?php

declare(strict_types=1);

namespace CodebarAg\Vertec;

use CodebarAg\Vertec\Dto\Absences\GetAbsencesDto;
use CodebarAg\Vertec\Dto\AbsenceTypes\GetAbsenceTypesDto;
use CodebarAg\Vertec\Dto\Projects\GetProjectsDto;
use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\Absences\GetAbsencesRequest;
use CodebarAg\Vertec\Requests\AbsenceTypes\GetAbsenceTypesRequest;
use CodebarAg\Vertec\Requests\Projects\GetProjectsRequest;
use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\Responses\Absences\AbsenceResponse;
use CodebarAg\Vertec\Responses\AbsenceTypes\AbsenceTypeResponse;
use CodebarAg\Vertec\Responses\Projects\ProjectResponse;
use CodebarAg\Vertec\Responses\Users\UserResponse;
use Saloon\Http\Auth\TokenAuthenticator;
use Saloon\Http\Connector;
use Saloon\Traits\Plugins\HasTimeout;

class VertecConnector extends Connector
{
    use HasTimeout;

    /** The seconds a request waits for the connection and for the answer when nothing else is configured. */
    private const float DEFAULT_TIMEOUT = 30.0;

    public function resolveBaseUrl(): string
    {
        $url = config('vertec.url');

        return is_string($url) ? rtrim($url, '/') : '';
    }

    /** The seconds to wait for the connection to Vertec (vertec.connect_timeout), 30 when none is configured. */
    public function getConnectTimeout(): float
    {
        return $this->seconds(config('vertec.connect_timeout')) ?? self::DEFAULT_TIMEOUT;
    }

    /** The seconds to wait for the answer of Vertec (vertec.request_timeout), 30 when none is configured. */
    public function getRequestTimeout(): float
    {
        return $this->seconds(config('vertec.request_timeout')) ?? self::DEFAULT_TIMEOUT;
    }

    /** A configured number of seconds. Null when it is not set or not a number above zero: zero would wait without end. */
    private function seconds(mixed $value): ?float
    {
        return is_numeric($value) && (float) $value > 0 ? (float) $value : null;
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

    public function getAbsenceTypes(?GetAbsenceTypesDto $filter = null): AbsenceTypeResponse
    {
        return AbsenceTypeResponse::collectionFromResponse(
            $this->send(new GetAbsenceTypesRequest($filter ?? new GetAbsenceTypesDto))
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
