<?php

namespace App\Core\Api;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Shared pagination contract for list endpoints: page >= 1 and one of the supported page sizes. */
final class Pagination
{
    public const SIZES = [10, 20, 50, 100];

    public static function limit(mixed $value = null): int
    {
        if ($value === null) {
            return 10;
        }
        if (!is_scalar($value) || !in_array((string) $value, array_map('strval', self::SIZES), true)) {
            throw new BadRequestHttpException('limit must be one of 10, 20, 50, or 100.');
        }
        return (int) $value;
    }

    public static function pages(int $total, int $limit): int
    {
        return (int) ceil($total / $limit);
    }
}
