<?php

declare(strict_types=1);

namespace App\Feature\Teams\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_group_teams')]
/** Doctrine entity that stores team data. */
class Team
{
    #[ORM\Column(type: 'json')]
    public array $gameIds = [];

    #[ORM\Column(type: 'json')]
    public array $serverIds = [];

    #[ORM\Column(nullable: true)]
    public ?int $defaultServerId = null;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    public string $name;
}
