<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Employees;

use CodebarAg\Vertec\Dto\Employees\EmployeeDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

final class EmployeeResponse extends VertecResponse
{
    /** @var EmployeeDto[]|null */
    private ?array $dto = null;

    private function __construct(Response $response)
    {
        parent::__construct($response);
    }

    public static function collectionFromResponse(Response $response): self
    {
        $instance = new self($response);

        if ($instance->successful()) {
            $instance->dto = array_map(fn (array $employee) => EmployeeDto::fromResponse($employee), $instance->objects());
        }

        return $instance;
    }

    /** @return EmployeeDto[]|null */
    public function dto(): ?array
    {
        return $this->dto;
    }
}
