<?php

namespace CodebarAg\Vertec\Dto\Absences;

use Illuminate\Support\Arr;

class AbsenceDto
{
    /** @param array<string, mixed> $values */
    public function __construct(
        public string $id,
        public ?string $employeeId,
        public ?string $typeId,
        public ?string $typeCode,
        public ?string $typeName,
        public ?string $from,
        public ?string $to,
        public ?int $minutes,
        public ?bool $active,
        public array $values,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromResponse(array $data): self
    {
        $id = Arr::get($data, 'objid', '');
        $minutes = Arr::get($data, 'minutenAbwesend');

        return new self(
            id: is_string($id) ? $id : '',
            // Vertec answers with the English member names ("user", "typelink"), whatever name was asked for.
            employeeId: self::reference($data, ['user', 'bearbeiter']),
            typeId: self::reference($data, ['typelink', 'typLink']),
            typeCode: self::text($data, 'typeCode'),
            typeName: self::text($data, 'typeName'),
            from: self::text($data, 'datum'),
            to: self::text($data, 'bisDatum'),
            minutes: is_numeric($minutes) ? (int) $minutes : null,
            active: match (Arr::get($data, 'aktiv')) {
                '1', 'Y' => true,
                '0', 'N' => false,
                default => null,
            },
            values: Arr::except($data, 'objid'),
        );
    }

    /** @param array<string, mixed> $data */
    private static function text(array $data, string $key): ?string
    {
        $value = Arr::get($data, $key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * The object id a link member points to.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $keys
     */
    private static function reference(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            $link = Arr::get($data, $key);
            $id = is_array($link) ? (Arr::get($link, 'objref') ?? Arr::get($link, 'objlist.objref')) : $link;

            if (is_string($id) && $id !== '') {
                return $id;
            }
        }

        return null;
    }
}
