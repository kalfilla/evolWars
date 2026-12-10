<?php

declare(strict_types=1);

namespace App\Feature\Announcements\Entity;

use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_announcement_read_history')]
#[ORM\Index(columns: ['announcement_id', 'occurred_at'])]
/** Doctrine entity that stores read history data. */
class ReadHistory
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Announcement $announcement;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?User $reader = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?User $performedBy = null;

    #[ORM\Column(length: 100)]
    public string $username;

    #[ORM\Column(length: 100)]
    public string $actor;

    #[ORM\Column(length: 10)]
    public string $action;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $occurredAt;
}
