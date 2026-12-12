<?php

declare(strict_types=1);

namespace App\Feature\Events\Entity;

use App\Feature\Catalog\Entity\CatalogEntry;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'events_series_occurrence_unique', columns: ['series', 'occurrence_at'])]
#[ORM\Table(name: 'ew_event_events')]
#[ORM\Index(columns: ['starts_at'])]
#[ORM\Index(name: 'IDX_EVENTS_DIFFICULTY', columns: ['difficulty_id'])]
/** Doctrine entity that stores event data. */
class Event
{
    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'RESTRICT')]
    public ?CatalogEntry $game = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'RESTRICT')]
    public ?CatalogEntry $eventType = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'RESTRICT')]
    public ?CatalogEntry $gameMap = null;

    #[ORM\ManyToOne, ORM\JoinColumn(onDelete: 'RESTRICT')]
    public ?CatalogEntry $venue = null;

    #[ORM\ManyToOne, ORM\JoinColumn(name: 'difficulty_id', onDelete: 'SET NULL', foreignKeyName: 'FK_EVENTS_DIFFICULTY')]
    public ?CatalogEntry $difficultyEntry = null;

    #[ORM\Column(type: 'json', nullable: true)]
    public ?array $repeatRule = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $occurrenceAt = null;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    public ?int $id = null;

    /** @var Collection<int, Team> */
    #[ORM\ManyToMany(targetEntity: Team::class)]
    #[ORM\JoinTable(name: 'ew_event_team_scope')]
    #[ORM\JoinColumn(name: 'event_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'team_id', onDelete: 'RESTRICT')]
    private Collection $teams;

    /** @var Collection<int, Squad> */
    #[ORM\ManyToMany(targetEntity: Squad::class)]
    #[ORM\JoinTable(name: 'ew_event_squad_scope')]
    #[ORM\JoinColumn(name: 'event_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'squad_id', onDelete: 'RESTRICT')]
    private Collection $squads;

    #[ORM\Column(type: 'json', options: ['default' => '[]'])]
    public array $fieldSchema = [];

    #[ORM\Column(type: 'json', options: ['default' => '{}'])]
    public array $eventFields = [];

    #[ORM\Column(type: 'json', options: ['default' => '{}'])]
    public array $resultFields = [];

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

    #[ORM\Column(length: 8, nullable: true)]
    public ?string $matchMode = null;

    #[ORM\Column(type: 'json', nullable: true)]
    public ?array $roundHalves = null;

    public function canRecordResult(): bool
    {
        return 1 === count($this->scopes()) && ('war' === $this->type || ('training' === $this->type && 'pcw' === $this->matchMode));
    }

    #[ORM\Column(nullable: true)]
    public ?int $roundsWon = null;

    #[ORM\Column(nullable: true)]
    public ?int $roundsLost = null;
    public function __construct()
    {
        $this->teams = new ArrayCollection();
        $this->squads = new ArrayCollection();
    }

    public function __clone()
    {
        $this->id = null;
        $this->teams = new ArrayCollection($this->teams->getValues());
        $this->squads = new ArrayCollection($this->squads->getValues());
    }

    /** @param list<Team|Squad> $scopes */
    public function setScopes(array $scopes): void
    {
        $this->teams = new ArrayCollection(array_values(array_filter($scopes, static fn (Team|Squad $scope): bool => $scope instanceof Team)));
        $this->squads = new ArrayCollection(array_values(array_filter($scopes, static fn (Team|Squad $scope): bool => $scope instanceof Squad)));
    }

    /** @return list<Team|Squad> */
    public function scopes(): array
    {
        return [...$this->teams->getValues(), ...$this->squads->getValues()];
    }

}
