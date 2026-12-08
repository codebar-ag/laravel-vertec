<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Absences;

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

/**
 * @extends VertecResponse<AbsenceDto>
 */
final readonly class AbsenceResponse extends VertecResponse
{
    public static function collectionFromResponse(Response $response): self
    {
        return new self($response);
    }

    protected function toDto(array $object): AbsenceDto
    {
        return AbsenceDto::fromResponse($object);
    }
}
