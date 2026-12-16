<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Users;

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Translation;
use CodebarAg\Vertec\Translations\Users\GetUsersTranslation;

/**
 * @extends QueryRequest<GetUsersDto>
 */
class GetUsersRequest extends QueryRequest
{
    public function __construct(GetUsersDto $filter = new GetUsersDto)
    {
        parent::__construct($filter);
    }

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
}
