<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_catalog_entries')]
#[ORM\UniqueConstraint(name: 'catalog_entry_name_unique', columns: ['kind', 'parent_id', 'name'])]
class CatalogEntry
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 20)]
    public string $kind;

    #[ORM\Column(length: 160)]
    public string $name;

    #[ORM\Column(length: 80)]
    public string $code = '';

    #[ORM\ManyToOne(targetEntity: self::class), ORM\JoinColumn(onDelete: 'RESTRICT')]
    public ?self $parent = null;
}
