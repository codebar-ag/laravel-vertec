<?php

namespace CodebarAg\Vertec\Requests\Absences;

use CodebarAg\Vertec\Requests\QueryRequest;

class GetAbsencesRequest extends QueryRequest
{
    protected function ocl(): string
    {
        return 'abwesenheit';
    }

    /** @return array<int, string> */
    protected function members(): array
    {
        return ['bearbeiter', 'datum', 'bisDatum', 'minutenAbwesend'];
    }
}
