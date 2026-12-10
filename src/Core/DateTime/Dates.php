<?php

namespace App\Core\DateTime;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Parses API date-time input and normalizes instants to UTC. */
final class Dates
{
    public const PATTERN = '^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-](?:[01]\d|2[0-3]):[0-5]\d)$';

    public static function parse(mixed $value): DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/'.self::PATTERN.'/D', $value)) {
            throw new BadRequestHttpException('Provide a date in ISO 8601 format with an explicit time zone.');
        }

        try {
            $date = new DateTimeImmutable($value);
            if (!DateTimeImmutable::getLastErrors() && !str_starts_with($value, '0000')) {
                return $date;
            }
        } catch (\Exception) {
        }

        throw new BadRequestHttpException('The date is invalid.');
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
