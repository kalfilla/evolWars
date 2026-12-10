<?php

declare(strict_types=1);

namespace App\Feature\Users\Entity;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Feature\Catalog\Entity\CatalogEntry;
use Symfony\Component\Security\Core\User\{PasswordAuthenticatedUserInterface, UserInterface};

#[ORM\Entity]
#[ORM\Table(name: 'ew_auth_users')]
#[ORM\Index(name: 'idx_user_country', columns: ['country_id'])]
#[ORM\Index(name: 'idx_user_province', columns: ['province_id'])]
#[ORM\Index(name: 'idx_user_locality', columns: ['locality_id'])]
/** Doctrine entity that stores user data. */
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Column(type: 'json')]
    public array $settings = [];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    public string $username;

    #[ORM\Column(length: 100)]
    public string $displayName;

    #[ORM\Column(length: 254, unique: true)]
    public string $email;

    #[ORM\Column(options: ['default' => false])]
    public bool $emailVerified = false;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $password = null;

    #[ORM\Column(length: 255, unique: true, nullable: true)]
    public ?string $googleSubject = null;

    #[ORM\Column(length: 20)]
    public string $globalRole = 'member';

    #[ORM\Column]
    public bool $active = true;

    #[ORM\Column(length: 64, unique: true, nullable: true)]
    public ?string $calendarHash = null;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $avatar = null;

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $firstName = null;

    #[ORM\Column(length: 150, nullable: true)]
    public ?string $lastName = null;

    #[ORM\Column(length: 150, nullable: true)]
    public ?string $secondSurname = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $address = null;

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $province = null;

    #[ORM\ManyToOne(targetEntity: CatalogEntry::class)]
    #[ORM\JoinColumn(name: 'country_id', onDelete: 'SET NULL')]
    public ?CatalogEntry $country = null;

    #[ORM\ManyToOne(targetEntity: CatalogEntry::class)]
    #[ORM\JoinColumn(name: 'province_id', onDelete: 'SET NULL')]
    public ?CatalogEntry $provinceEntry = null;

    #[ORM\ManyToOne(targetEntity: CatalogEntry::class)]
    #[ORM\JoinColumn(name: 'locality_id', onDelete: 'SET NULL')]
    public ?CatalogEntry $locality = null;

    #[ORM\Column(length: 20, nullable: true)]
    public ?string $postalCode = null;

    #[ORM\Column(length: 40, nullable: true)]
    public ?string $phone = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $website = null;

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $steamId = null;

    #[ORM\Column(type: 'text', nullable: true)]
    public ?string $description = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    public ?\DateTimeImmutable $birthDate = null;

    /** @var Collection<int, GameAccount> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: GameAccount::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    public Collection $gameAccounts;

    public function __construct()
    {
        $this->gameAccounts = new ArrayCollection();
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->id;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    public function eraseCredentials(): void {}
}
