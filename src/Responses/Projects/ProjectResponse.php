<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Responses\Projects;

use CodebarAg\Vertec\Dto\Projects\ProjectDto;
use CodebarAg\Vertec\Responses\VertecResponse;
use Saloon\Http\Response;

/**
 * @extends VertecResponse<ProjectDto>
 */
final readonly class ProjectResponse extends VertecResponse
{
    public static function collectionFromResponse(Response $response): self
    {
        return new self($response);
    }

    protected function toDto(array $object): ProjectDto
    {
        return ProjectDto::fromResponse($object);
    }
}
