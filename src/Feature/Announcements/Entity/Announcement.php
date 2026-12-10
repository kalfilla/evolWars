<?php

declare(strict_types=1);

namespace App\Feature\Announcements\Entity;

use App\Feature\Catalog\Entity\CatalogEntry;
use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'ew_announcement_notices')]
/** Doctrine entity that stores announcement data. */
class Announcement
{
    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'RESTRICT')]
    public ?Team $team = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'RESTRICT')]
    public ?Squad $squad = null;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\Column(length: 200)]
    public string $title;

    #[ORM\Column(type: 'text')]
    public string $body;

    #[ORM\Column]
    public int $priority = 2;

    #[ORM\ManyToOne, ORM\JoinColumn(name: 'priority_id', nullable: true, onDelete: 'RESTRICT')]
    public ?CatalogEntry $priorityEntry = null;

    #[ORM\OneToOne, ORM\JoinColumn(name: 'generated_event_id', nullable: true, unique: true, onDelete: 'SET NULL')]
    public ?Event $generatedEvent = null;

    #[ORM\Column(length: 12)]
    public string $contentType = 'simple';

    #[ORM\Column(length: 10)]
    public string $bodyFormat = 'markdown';

    #[ORM\Column]
    public bool $emailRequested = false;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?User $author = null;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $expiresAt = null;
}
