<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Employees;

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

/**
 * @extends VertecResponse<EmployeeDto>
 */
final readonly class EmployeeResponse extends VertecResponse
{
    public static function collectionFromResponse(Response $response): self
    {
        return new self($response);
    }

    protected function toDto(array $object): EmployeeDto
    {
        return EmployeeDto::fromResponse($object);
    }
}
