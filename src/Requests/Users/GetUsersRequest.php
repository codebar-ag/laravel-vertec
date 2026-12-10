<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Users;

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;

class GetUsersRequest extends QueryRequest
{
    public function __construct(protected readonly GetUsersDto $filter = new GetUsersDto) {}

    protected function ocl(): string
    {
        return Ocl::select('user', [
            Ocl::whereFlag('active', $this->filter->active),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /** @return array<string, string> */
    protected function members(): array
    {
        return [
            'name' => 'name',
            'abbreviation' => 'kuerzel',
        ];
    }

    public function limit(): ?int
    {
        return $this->filter->limit;
    }

    public function offset(): int
    {
        return $this->filter->offset;
    }

    /** @return array<int, string> */
    public function customFields(): array
    {
        return array_values(array_unique($this->filter->customFields));
    }
}
