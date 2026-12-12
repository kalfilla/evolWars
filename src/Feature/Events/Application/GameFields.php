<?php

declare(strict_types=1);

namespace App\Feature\Events\Application;

use App\Core\Api\Input;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Validates game field definitions and applies partial updates to event or result values. */
final class GameFields
{
    public const STARTING_SIDE = 'starting-side';

    public function definitions(mixed $definitions): array
    {
        if (!is_array($definitions) || !array_is_list($definitions) || count($definitions) > 40) {
            throw new BadRequestHttpException('Supply a list of up to 40 field definitions.');
        }
        $fields = [];
        foreach ($definitions as $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new BadRequestHttpException('Each field definition must be an object.');
            }
            Input::only($item, ['key', 'label', 'phase', 'type', 'required', 'options', 'order']);
            $key = Input::text($item['key'] ?? null, 'key', 48);
            if (!preg_match('/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/D', $key) || isset($fields[$key])) {
                throw new BadRequestHttpException('Use a unique lower-case field key.');
            }
            $type = Input::choice($item['type'] ?? null, 'type', ['text', 'number', 'boolean', 'choice']);
            $phase = Input::choice($item['phase'] ?? null, 'phase', ['event', 'result']);
            $options = $item['options'] ?? [];
            if (!is_array($options) || !array_is_list($options) || count($options) > 40
                || ('choice' === $type && !$options) || ('choice' !== $type && $options)) {
                throw new BadRequestHttpException('Choice fields require a list of options.');
            }
            $options = array_map(static fn (mixed $option): string => Input::text($option, 'option', 100), $options);
            if (count($options) !== count(array_unique($options))) {
                throw new BadRequestHttpException('Choice options must be unique.');
            }
            if (self::STARTING_SIDE === $key && ('result' !== $phase || 'choice' !== $type || array_diff($options, ['CT', 'TT']))) {
                throw new BadRequestHttpException('The starting-side field is a result choice with CT or TT options.');
            }
            $fields[$key] = [
                'key' => $key, 'label' => Input::text($item['label'] ?? null, 'label', 100),
                'phase' => $phase, 'type' => $type, 'options' => $options,
                'required' => Input::boolean($item['required'] ?? false, 'required'),
                'order' => Input::number($item['order'] ?? count($fields), 'order', 1000),
            ];
        }
        uasort($fields, static fn (array $a, array $b): int => [$a['order'], $a['key']] <=> [$b['order'], $b['key']]);

        return array_values($fields);
    }

    public function values(array $schema, string $phase, array $existing, mixed $changes): array
    {
        if (!is_array($changes) || ($changes && array_is_list($changes))) {
            throw new BadRequestHttpException('Field values must be an object.');
        }
        $definitions = array_column(array_filter($schema, static fn (array $field): bool => $phase === $field['phase']), null, 'key');
        Input::only($changes, array_keys($definitions));
        foreach ($changes as $key => $value) {
            if (null === $value) {
                unset($existing[$key]);
                continue;
            }
            $field = $definitions[$key];
            $existing[$key] = match ($field['type']) {
                'text' => Input::text($value, $key, 1000),
                'number' => $this->number($value),
                'boolean' => Input::boolean($value, $key),
                'choice' => Input::choice($value, $key, $field['options']),
            };
        }
        foreach ($definitions as $key => $field) {
            if ($field['required'] && !isset($existing[$key])) {
                throw new BadRequestHttpException(sprintf('The %s field is required.', $key));
            }
        }

        return $existing;
    }

    private function number(mixed $value): int|float
    {
        if ((!is_int($value) && !is_float($value)) || !is_finite($value)) {
            throw new BadRequestHttpException('Supply a finite number.');
        }

        return $value;
    }
}
