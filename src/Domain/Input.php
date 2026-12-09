<?php

namespace App\Domain;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class Input
{
    public static function body(Request $request): array
    {
        try {
            $data = json_decode($request->getContent(), false, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('El cuerpo debe ser un objeto JSON válido.');
        }
        if (!$data instanceof \stdClass) {
            throw new BadRequestHttpException('El cuerpo debe ser un objeto JSON.');
        }

        return (array) json_decode($request->getContent(), true, 32, JSON_THROW_ON_ERROR);
    }

    public static function text(mixed $value, string $field, int $max, int $min = 1): string
    {
        if (!is_string($value) || mb_strlen($value) > $max || mb_strlen(trim($value)) < $min || str_contains($value, "\0")) {
            throw new BadRequestHttpException("El campo $field no es válido.");
        }
        return $value;
    }

    public static function choice(mixed $value, string $field, array $choices): string
    {
        if (!in_array($value, $choices, true)) {
            throw new BadRequestHttpException("El valor de $field no está permitido.");
        }
        return $value;
    }

    public static function number(mixed $value, string $field, int $max = 2147483647, int $min = 0): int
    {
        if (!is_int($value) || $value < $min || $value > $max) {
            throw new BadRequestHttpException("El campo $field debe ser un entero entre $min y $max.");
        }
        return $value;
    }

    public static function queryInt(mixed $value, string $field, int $max, int $min = 1): int
    {
        return self::number(filter_var($value, FILTER_VALIDATE_INT), $field, $max, $min);
    }

    public static function boolean(mixed $value, string $field): bool
    {
        if (!is_bool($value)) {
            throw new BadRequestHttpException("El campo $field debe ser booleano.");
        }
        return $value;
    }

    public static function only(array $data, array $fields): void
    {
        $unknown = array_diff(array_keys($data), $fields);
        if ($unknown) {
            throw new BadRequestHttpException('Campos desconocidos: '.implode(', ', $unknown).'.');
        }
    }
}
