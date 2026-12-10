<?php

declare(strict_types=1);

namespace App\Feature\Auth\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

/** Holds a single-use, time-limited email verification link for a user. */
#[ORM\Entity]
#[ORM\Table(name: 'ew_auth_email_verifications')]
class EmailVerification
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(length: 254)]
    public string $email;

    #[ORM\Column(length: 64, unique: true)]
    public string $tokenDigest;

    #[ORM\Column]
    public \DateTimeImmutable $expiresAt;
}
