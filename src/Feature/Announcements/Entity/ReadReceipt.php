<?php

declare(strict_types=1);

namespace App\Feature\Announcements\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_announcement_read_receipts')]
#[ORM\UniqueConstraint(columns: ['announcement_id', 'user_id'])]
/** Doctrine entity that stores read receipt data. */
class ReadReceipt
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Announcement $announcement;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $seenAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $hiddenAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $acknowledgedAt = null;
}
