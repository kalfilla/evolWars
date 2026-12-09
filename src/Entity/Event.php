<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'events')]
#[ORM\Index(columns: ['squad_id', 'starts_at'])]
#[ORM\Index(columns: ['starts_at'])]
class Event
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public Squad $squad;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?User $author = null;

    #[ORM\Column(length: 160)]
    public string $title;

    #[ORM\Column(length: 10)]
    public string $type;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $startsAt;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $endsAt;

    #[ORM\Column(type: 'text')]
    public string $description = '';

    #[ORM\Column(type: 'text')]
    public string $comments = '';

    #[ORM\Column(length: 160)]
    public string $opponent = '';

    #[ORM\Column(length: 100)]
    public string $difficulty = '';

    #[ORM\Column(length: 255)]
    public string $server = '';

    #[ORM\Column(length: 160)]
    public string $map = '';

    #[ORM\Column(length: 12)]
    public string $status = 'draft';

    #[ORM\Column(length: 32, nullable: true)]
    public ?string $series = null;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $updatedAt;

    #[ORM\Column]
    public int $revision = 0;

    #[ORM\Column(nullable: true)]
    public ?int $roundsWon = null;

    #[ORM\Column(nullable: true)]
    public ?int $roundsLost = null;
}
