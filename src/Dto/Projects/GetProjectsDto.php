<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Dto\Projects;

class GetProjectsDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) projects.
     * @param  string|null  $code  Only the project with exactly this code.
     */
    public function __construct(
        public readonly ?bool $active = null,
        public readonly ?string $code = null,
    ) {}
}
