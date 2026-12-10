<?php

namespace App\Feature\DataImport\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_import_dataset_records')]
/** Doctrine entity that stores dataset record data. */
class DatasetRecord
{
    #[ORM\Id, ORM\Column(length: 32)]
    public string $dataset;

    #[ORM\Id, ORM\Column(length: 32)]
    public string $kind;

    #[ORM\Id, ORM\Column(length: 255)]
    public string $sourceKey;

    #[ORM\Column(nullable: true)]
    public ?int $entityId = null;

    #[ORM\Column(type: 'json')]
    public array $metadata = [];
}
