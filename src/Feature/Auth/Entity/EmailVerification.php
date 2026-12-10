<?php

declare(strict_types=1);

namespace App\Feature\Auth\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

/** Holds a single-use, time-limited email verification link for a user. */
#[ORM\Entity]
#[ORM\Table(name: 'ew_auth_email_verifications')]
#[ORM\Index(name: 'idx_email_verification_user', columns: ['user_id'])]
#[ORM\UniqueConstraint(name: 'email_verification_digest_unique', columns: ['token_digest'])]
class EmailVerification
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(length: 254)]
    public string $email;

    #[ORM\Column(length: 64)]
    public string $tokenDigest;

    #[ORM\Column]
    public \DateTimeImmutable $expiresAt;
}
