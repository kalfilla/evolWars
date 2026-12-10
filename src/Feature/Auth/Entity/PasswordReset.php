<?php

declare(strict_types=1);

namespace App\Feature\Auth\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_auth_password_resets')]
#[ORM\UniqueConstraint(name: 'ew_auth_password_reset_digest_unique', columns: ['token_digest'])]
/** Doctrine entity that stores password reset data. */
class PasswordReset
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(name: 'token_digest', length: 64)]
    public string $tokenDigest;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $expiresAt;
}
