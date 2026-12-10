<?php

declare(strict_types=1);

namespace App\Feature\Appearance\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Metadata for image files stored on the configured static content volume. */
#[ORM\Entity]
#[ORM\Table(name: 'ew_branding_assets')]
#[ORM\UniqueConstraint(name: 'branding_asset_name_kind_unique', columns: ['kind', 'name'])]
#[ORM\UniqueConstraint(name: 'branding_asset_file_name_unique', columns: ['file_name'])]
/** Doctrine entity that stores branding asset data. */
class BrandingAsset
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 20)]
    public string $kind;

    #[ORM\Column(length: 120)]
    public string $name;

    #[ORM\Column(length: 255)]
    public string $fileName;

    #[ORM\Column]
    public bool $active = false;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;
}
