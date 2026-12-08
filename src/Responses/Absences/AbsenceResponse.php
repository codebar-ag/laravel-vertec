<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Absences;

use CodebarAg\Vertec\Dto\Absences\AbsenceDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

final class AbsenceResponse extends VertecResponse
{
    /** @var AbsenceDto[]|null */
    private ?array $dto = null;

    private function __construct(Response $response)
    {
        parent::__construct($response);
    }

    public static function collectionFromResponse(Response $response): self
    {
        $instance = new self($response);

        if ($instance->successful()) {
            $instance->dto = array_map(fn (array $absence) => AbsenceDto::fromResponse($absence), $instance->objects());
        }

        return $instance;
    }

    /** @return AbsenceDto[]|null */
    public function dto(): ?array
    {
        return $this->dto;
    }
}
