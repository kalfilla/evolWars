<?php

namespace App\Core\Doctrine;

use App\Core\DateTime\Dates;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\DateTimeImmutableType;

/** Maps UTC-normalized date-time instants to and from PostgreSQL timestamps. */
final class UtcDateTimeType extends DateTimeImmutableType
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'TIMESTAMP(6) WITHOUT TIME ZONE';
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if ($value instanceof DateTimeImmutable) {
            return Dates::utc($value)->format('Y-m-d H:i:s.u');
        }

        return parent::convertToDatabaseValue($value, $platform);
    }
}
