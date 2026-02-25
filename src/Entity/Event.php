<?php

namespace App\Entity;

use App\Repository\EventRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass=EventRepository::class)
 */
class Event
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     * @Groups({"public", "detail", "admin"})
     */
    private ?int $id = null;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank
     * @Assert\Length(max=255)
     * @Groups({"public", "detail", "admin"})
     */
    private ?string $title = null;

    /**
     * @ORM\Column(type="text")
     * @Assert\NotBlank
     * @Groups({"detail", "admin"})
     */
    private ?string $description = null;

    /**
     * @ORM\Column(type="string", length=255)
     * @Assert\NotBlank
     * @Assert\Length(max=255)
     * @Groups({"detail", "admin"})
     */
    private ?string $location = null;

    /**
     * @ORM\Column(type="datetime")
     * @Assert\NotNull
     * @Groups({"public", "detail", "admin"})
     */
    private ?\DateTimeInterface $startDate = null;

    /**
     * @ORM\Column(type="datetime")
     * @Assert\NotNull
     * @Groups({"public", "detail", "admin"})
     */
    private ?\DateTimeInterface $endDate = null;

    /**
     * @ORM\Column(type="integer", nullable=true)
     * @Assert\Positive
     * @Groups({"detail", "admin"})
     */
    private ?int $maxParticipants = null;

    /**
     * @ORM\Column(type="decimal", precision=10, scale=2, nullable=true)
     * @Groups({"detail", "admin"})
     */
    private ?string $price = null;

    /**
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice(choices={Event::STATUS_DRAFT, Event::STATUS_PUBLISHED, Event::STATUS_CANCELLED, Event::STATUS_COMPLETED})
     * @Groups({"public", "detail", "admin"})
     */
    private string $status = self::STATUS_DRAFT;

    /**
     * @ORM\Column(type="datetime_immutable")
     * @Groups({"detail", "admin"})
     */
    private \DateTimeImmutable $createdAt;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Groups({"detail", "admin"})
     */
    private ?string $image = null;

    /**
     * @ORM\ManyToOne(targetEntity=User::class, inversedBy="eventsOrganized")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"detail", "admin"})
     */
    private ?User $organizer = null;

    /**
     * @ORM\ManyToOne(targetEntity=Category::class, inversedBy="events")
     * @ORM\JoinColumn(nullable=false)
     * @Groups({"public", "detail", "admin"})
     */
    private ?Category $category = null;

    /**
     * @var Collection<int, User>
     * @ORM\ManyToMany(targetEntity=User::class, inversedBy="participatingEvents")
     * @ORM\JoinTable(name="event_participants")
     */
    private Collection $participants;

    /**
     * @var Collection<int, Participation>
     * @ORM\OneToMany(targetEntity=Participation::class, mappedBy="event", orphanRemoval=true, cascade={"persist"})
     */
    private Collection $participations;

    /**
     * @var Collection<int, Review>
     * @ORM\OneToMany(targetEntity=Review::class, mappedBy="event", orphanRemoval=true)
     */
    private Collection $reviews;

    /**
     * @var Collection<int, User>
     * @ORM\ManyToMany(targetEntity=User::class, mappedBy="favoriteEvents")
     */
    private Collection $favoritedBy;

    public function __construct()
    {
        $this->participants = new ArrayCollection();
        $this->participations = new ArrayCollection();
        $this->reviews = new ArrayCollection();
        $this->favoritedBy = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(string $location): self
    {
        $this->location = $location;

        return $this;
    }

    public function getStartDate(): ?\DateTimeInterface
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTimeInterface $startDate): self
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTimeInterface
    {
        return $this->endDate;
    }

    public function setEndDate(\DateTimeInterface $endDate): self
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function getMaxParticipants(): ?int
    {
        return $this->maxParticipants;
    }

    public function setMaxParticipants(?int $maxParticipants): self
    {
        $this->maxParticipants = $maxParticipants;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(?string $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;

        return $this;
    }

    public function getOrganizer(): ?User
    {
        return $this->organizer;
    }

    public function setOrganizer(?User $organizer): self
    {
        $this->organizer = $organizer;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): self
    {
        $this->category = $category;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(User $participant): self
    {
        if (!$this->participants->contains($participant)) {
            $this->participants[] = $participant;
        }

        return $this;
    }

    public function removeParticipant(User $participant): self
    {
        $this->participants->removeElement($participant);

        return $this;
    }

    /**
     * @return Collection<int, Participation>
     */
    public function getParticipations(): Collection
    {
        return $this->participations;
    }

    public function addParticipation(Participation $participation): self
    {
        if (!$this->participations->contains($participation)) {
            $this->participations[] = $participation;
            $participation->setEvent($this);
        }

        return $this;
    }

    public function removeParticipation(Participation $participation): self
    {
        if ($this->participations->removeElement($participation)) {
            if ($participation->getEvent() === $this) {
                $participation->setEvent(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Review $review): self
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews[] = $review;
            $review->setEvent($this);
        }

        return $this;
    }

    public function removeReview(Review $review): self
    {
        if ($this->reviews->removeElement($review)) {
            if ($review->getEvent() === $this) {
                $review->setEvent(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getFavoritedBy(): Collection
    {
        return $this->favoritedBy;
    }

    public function addFavoritedBy(User $user): self
    {
        if (!$this->favoritedBy->contains($user)) {
            $this->favoritedBy[] = $user;
            $user->addFavoriteEvent($this);
        }

        return $this;
    }

    public function removeFavoritedBy(User $user): self
    {
        if ($this->favoritedBy->removeElement($user)) {
            $user->removeFavoriteEvent($this);
        }

        return $this;
    }

    public function getAverageRating(): float
    {
        if ($this->reviews->count() === 0) {
            return 0.0;
        }

        $total = array_reduce(
            $this->reviews->toArray(),
            static function (int $carry, Review $review): int {
                return $carry + $review->getRating();
            },
            0
        );

        return round($total / $this->reviews->count(), 2);
    }

    public function hasParticipant(User $user): bool
    {
        return $this->participants->contains($user);
    }
}
