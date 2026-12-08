<?php

namespace CodebarAg\Vertec\Dto\Projects;

use Illuminate\Support\Arr;

class ProjectDto
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public string $id,
        public ?string $code,
        public ?string $description,
        public ?bool $active,
        public array $values,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromResponse(array $data): self
    {
        $id = Arr::get($data, 'objid', '');
        $code = Arr::get($data, 'code');
        $description = Arr::get($data, 'betreffend');
        $active = Arr::get($data, 'aktiv');

        return new self(
            id: is_string($id) ? $id : '',
            code: is_string($code) ? $code : null,
            description: is_string($description) ? $description : null,
            active: match ($active) {
                '1', 'Y' => true,
                '0', 'N' => false,
                default => null,
            },
            values: Arr::except($data, 'objid'),
        );
    }
}
