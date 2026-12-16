<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Users;

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Translation;
use CodebarAg\Vertec\Translations\Users\GetUsersTranslation;

class GetUsersRequest extends QueryRequest
{
    public function __construct(protected readonly GetUsersDto $filter = new GetUsersDto) {}

    /** @return class-string<Translation> */
    protected function translation(): string
    {
        return GetUsersTranslation::class;
    }

    protected function ocl(): string
    {
        return Ocl::select($this->objects('user'), [
            Ocl::whereFlag($this->key('active'), $this->filter->active),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['name', 'abbreviation'];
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
