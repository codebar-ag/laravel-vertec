<?php

declare(strict_types=1);

namespace CodebarAg\Vertec\Tests\Support;

use CodebarAg\Vertec\Requests\Users\GetUsersRequest;
use CodebarAg\Vertec\VertecConnector;

final class UserGroups
{
    /**
     * The object ids of all user groups of the Vertec instance, which the package has no request for.
     *
     * @return array<int, string>
     */
    public static function ids(): array
    {
        $request = new class extends GetUsersRequest
        {
            protected function ocl(): string
            {
                return $this->objects('group');
            }

            protected function members(): array
            {
                return [];
            }
        };

        preg_match_all('/<objid>(\d+)<\/objid>/', (new VertecConnector)->send($request)->body(), $matches);

        return $matches[1];
    }
}
