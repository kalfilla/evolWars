<?php

declare(strict_types=1);

namespace App\Feature\Users\Entity;

use App\Feature\Catalog\Entity\CatalogEntry;
use Doctrine\ORM\Mapping as ORM;

/** Stores a user's configurable identifiers for one game catalog entry. */
#[ORM\Entity]
#[ORM\Table(name: 'ew_user_game_accounts')]
#[ORM\Index(name: 'idx_user_game_account_game', columns: ['game_id'])]
#[ORM\UniqueConstraint(name: 'user_game_account_unique', columns: ['user_id', 'game_id'])]
class GameAccount
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'gameAccounts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\ManyToOne(targetEntity: CatalogEntry::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    public CatalogEntry $game;

    #[ORM\Column(length: 80)]
    public string $firstLabel = 'Cuenta';

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $firstValue = null;

    #[ORM\Column(length: 80)]
    public string $secondLabel = 'Identificador';

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $secondValue = null;

    #[ORM\Column(length: 80, nullable: true)]
    public ?string $thirdLabel = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $thirdValue = null;
}
