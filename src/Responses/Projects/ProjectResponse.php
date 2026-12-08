<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Projects;

use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

final class ProjectResponse extends VertecResponse
{
    /** @var ProjectDto[]|null */
    private ?array $dto = null;

    private function __construct(Response $response)
    {
        parent::__construct($response);
    }

    public static function collectionFromResponse(Response $response): self
    {
        $instance = new self($response);

        if ($instance->successful()) {
            $instance->dto = array_map(fn (array $project) => ProjectDto::fromResponse($project), $instance->objects());
        }

        return $instance;
    }

    /** @return ProjectDto[]|null */
    public function dto(): ?array
    {
        return $this->dto;
    }
}
