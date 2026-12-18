<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Requests\Users;

use CodebarAg\Vertec\Dto\Users\GetUsersDto;
use CodebarAg\Vertec\Requests\QueryRequest;
use CodebarAg\Vertec\Support\Ocl;
use CodebarAg\Vertec\Translations\Translation;
use CodebarAg\Vertec\Translations\Users\GetUsersTranslation;

/** @extends QueryRequest<GetUsersDto> */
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
        return Ocl::select($this->users(), [
            Ocl::whereFlag($this->key('active'), $this->filter->active),
            Ocl::whereCustomFields($this->filter->whereCustomFields),
        ]);
    }

    private function users(): string
    {
        if ($this->filter->groupId === null) {
            return $this->objects('user');
        }

        $members = Ocl::membersOf($this->objects('group'), $this->key('members'), $this->filter->groupId);

        return Ocl::select($members, [Ocl::isKindOf($this->class('user'))]);
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['name', 'abbreviation', 'correspondenceEmail'];
    }
}
