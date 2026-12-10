<?php

declare(strict_types=1);

namespace App\Feature\Events\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_event_player_results')]
#[ORM\UniqueConstraint(columns: ['event_id', 'user_id'])]
/** Doctrine entity that stores player result data. */
class PlayerResult
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Event $event;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column]
    public int $frags;

    #[ORM\Column]
    public int $deaths;

    #[ORM\Column(nullable: true)]
    public ?int $firstFrags = null;

    #[ORM\Column(nullable: true)]
    public ?int $secondFrags = null;

    #[ORM\Column(nullable: true)]
    public ?int $firstDeaths = null;

    #[ORM\Column(nullable: true)]
    public ?int $secondDeaths = null;
}
