<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;
use Illuminate\Support\Arr;

class ProjectDto
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public readonly string $id,
        public readonly ?string $code,
        public readonly ?string $description,
        public readonly ?bool $active,
        public readonly array $values,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidResponseException
     */
    public static function fromResponse(array $data): self
    {
        return new self(
            id: Value::string($data, 'objid'),
            code: Value::nullableString($data, 'code'),
            description: Value::nullableString($data, 'betreffend'),
            active: Value::nullableBool($data, 'aktiv'),
            values: Arr::except($data, 'objid'),
        );
    }
}
