<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\{PasswordAuthenticatedUserInterface, UserInterface};

#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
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
