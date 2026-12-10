<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\AbsenceTypes;

use CodebarAg\Vertec\Dto\AbsenceTypes\AbsenceTypeDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

/**
 * @extends VertecResponse<AbsenceTypeDto>
 */
final readonly class AbsenceTypeResponse extends VertecResponse
{
    public static function collectionFromResponse(Response $response): self
    {
        return new self($response);
    }

    protected function toDto(array $object): AbsenceTypeDto
    {
        return AbsenceTypeDto::fromResponse($object);
    }
}
