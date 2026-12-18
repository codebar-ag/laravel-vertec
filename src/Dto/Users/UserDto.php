<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Users;

use CodebarAg\Vertec\Exceptions\InvalidResponseException;
use CodebarAg\Vertec\Support\Value;

class UserDto
{
    /**
     * @param  array<string, string|null>  $customFields
     * @param  array<string, mixed>  $values
     */
    public function __construct(
        public readonly string $id,
        public readonly ?string $name,
        public readonly ?string $abbreviation,
        public readonly ?string $email,
        public readonly array $customFields,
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
            name: Value::nullableString($data, 'name'),
            abbreviation: Value::nullableString($data, 'abbreviation'),
            email: Value::nullableString($data, 'correspondenceEmail'),
            customFields: Value::customFields($data),
            values: Value::members($data),
        );
    }
}
