<?php

namespace CodebarAg\Vertec\Dto\Projects;

class GetProjectsDto
{
    /**
     * @param  bool|null  $active  Only active (true) or only inactive (false) projects.
     * @param  string|null  $code  Only the project with exactly this code.
     */
    public function __construct(
        public ?bool $active = null,
        public ?string $code = null,
    ) {}
}
