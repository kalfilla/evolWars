<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\{PasswordAuthenticatedUserInterface, UserInterface};

#[ORM\Entity]
#[ORM\Table(name: 'ew_auth_users')]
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

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $address = null;

    #[ORM\Column(length: 100, nullable: true)]
    public ?string $province = null;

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
