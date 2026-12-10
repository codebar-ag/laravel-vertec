<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Users;

use CodebarAg\Vertec\Dto\Users\UserDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

/**
 * @extends VertecResponse<UserDto>
 */
final readonly class UserResponse extends VertecResponse
{
    public static function collectionFromResponse(Response $response): self
    {
        return new self($response);
    }

    protected function toDto(array $object): UserDto
    {
        return UserDto::fromResponse($object);
    }
}
