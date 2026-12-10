<?php

declare(strict_types=1);

namespace App\Feature\Events\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_event_attendance')]
#[ORM\UniqueConstraint(columns: ['event_id', 'user_id'])]
/** Doctrine entity that stores attendance data. */
class Attendance
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Event $event;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\Column(length: 12, nullable: true)]
    public ?string $status = null;

    #[ORM\Column]
    public bool $selected = false;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $updatedAt;
}
