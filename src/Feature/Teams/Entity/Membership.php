<?php

declare(strict_types=1);

namespace App\Feature\Teams\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_group_memberships')]
#[ORM\UniqueConstraint(name: 'v3_membership_team_unique', columns: ['user_id', 'team_id'])]
#[ORM\UniqueConstraint(name: 'v3_membership_squad_unique', columns: ['user_id', 'squad_id'])]
#[ORM\Index(columns: ['user_id', 'state'])]
/** Doctrine entity that stores membership data. */
class Membership
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    public ?Team $team = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    public ?Squad $squad = null;

    #[ORM\Column(length: 20)]
    public string $role;

    #[ORM\Column(length: 20)]
    public string $state = 'invited';
}
