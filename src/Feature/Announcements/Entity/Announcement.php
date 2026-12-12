<?php

declare(strict_types=1);

namespace App\Feature\Announcements\Entity;

use App\Feature\Catalog\Entity\CatalogEntry;
use App\Feature\Events\Entity\Event;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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

    /** @var Collection<int, Team> */
    #[ORM\ManyToMany(targetEntity: Team::class)]
    #[ORM\JoinTable(name: 'ew_announcement_team_audience')]
    #[ORM\JoinColumn(name: 'announcement_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'team_id', onDelete: 'RESTRICT')]
    private Collection $teams;

    /** @var Collection<int, Squad> */
    #[ORM\ManyToMany(targetEntity: Squad::class)]
    #[ORM\JoinTable(name: 'ew_announcement_squad_audience')]
    #[ORM\JoinColumn(name: 'announcement_id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'squad_id', onDelete: 'RESTRICT')]
    private Collection $squads;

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

    #[ORM\Column(options: ['default' => false])]
    public bool $acknowledgementRequired = false;

    #[ORM\ManyToOne, ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?User $author = null;

    #[ORM\Column(type: 'datetime_immutable')]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    public ?\DateTimeImmutable $expiresAt = null;
    public function __construct()
    {
        $this->teams = new ArrayCollection();
        $this->squads = new ArrayCollection();
    }

    /** @return list<Team|Squad> */
    public function audience(): array
    {
        $scopes = [...$this->teams->getValues(), ...$this->squads->getValues()];

        // Generated and imported notices may still use the original singular scope.
        return $scopes ?: array_values(array_filter([$this->team, $this->squad]));
    }

    /** @param list<Team|Squad> $scopes */
    public function replaceAudience(array $scopes): void
    {
        foreach ($this->teams as $team) {
            if (!in_array($team, $scopes, true)) {
                $this->teams->removeElement($team);
            }
        }
        foreach ($this->squads as $squad) {
            if (!in_array($squad, $scopes, true)) {
                $this->squads->removeElement($squad);
            }
        }
        foreach ($scopes as $scope) {
            $audience = $scope instanceof Team ? $this->teams : $this->squads;
            if (!$audience->contains($scope)) {
                $audience->add($scope);
            }
        }
        $single = count($scopes) === 1 ? $scopes[0] : null;
        $this->team = $single instanceof Team ? $single : null;
        $this->squad = $single instanceof Squad ? $single : null;
    }
}
