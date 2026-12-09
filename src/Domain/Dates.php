<?php

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class Dates
{
    public const PATTERN = '^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$';

    public static function parse(mixed $value): DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/'.self::PATTERN.'/D', $value)) {
            throw new BadRequestHttpException('Indica la fecha en ISO 8601 con zona horaria explícita.');
        }

        try {
            $date = new DateTimeImmutable($value);
            if (!DateTimeImmutable::getLastErrors() && !str_starts_with($value, '0000')) {
                return $date;
            }
        } catch (\Exception) {
        }

        throw new BadRequestHttpException('La fecha no es válida.');
    }

    public static function utc(DateTimeImmutable $date): DateTimeImmutable
    {
        return $date->setTimezone(new DateTimeZone('UTC'));
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
