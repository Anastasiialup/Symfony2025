<?php

namespace App\Entity;

use App\Repository\DormitoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: DormitoryRepository::class)]
class Dormitory
{
    // Додаємо константу для групи, що використовується Room, для чистоти
    public const ROOM_READ = 'room:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['dormitory:read', self::ROOM_READ])] // <<< ДОДАНО 'room:read'
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['dormitory:read', self::ROOM_READ])] // <<< ДОДАНО 'room:read'
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['dormitory:read', self::ROOM_READ])] // <<< ДОДАНО 'room:read'
    private ?string $address = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['dormitory:read'])]
    private ?string $city = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['dormitory:read'])]
    private ?string $phone = null;

    /**
     * @var Collection<int, Room>
     */
    #[ORM\OneToMany(targetEntity: Room::class, mappedBy: 'dormitory')]
    // Ми не включаємо всі колекції (rooms, staff, reviews) тут,
        // щоб уникнути циклічних посилань та величезної відповіді
    private Collection $rooms;

    /**
     * @var Collection<int, Staff>
     */
    #[ORM\OneToMany(targetEntity: Staff::class, mappedBy: 'dormitory')]
    private Collection $staff;

    /**
     * @var Collection<int, Review>
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'dormitory')]
    private Collection $reviews;

    public function __construct()
    {
        $this->rooms = new ArrayCollection();
        $this->staff = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    /**
     * @return Collection<int, Room>
     */
    public function getRooms(): Collection
    {
        return $this->rooms;
    }

    public function addRoom(Room $room): static
    {
        if (!$this->rooms->contains($room)) {
            $this->rooms->add($room);
            $room->setDormitory($this);
        }

        return $this;
    }

    public function removeRoom(Room $room): static
    {
        if ($this->rooms->removeElement($room)) {
            // set the owning side to null (unless already changed)
            if ($room->getDormitory() === $this) {
                $room->setDormitory(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Staff>
     */
    public function getStaff(): Collection
    {
        return $this->staff;
    }

    public function addStaff(Staff $staff): static
    {
        if (!$this->staff->contains($staff)) {
            $this->staff->add($staff);
            $staff->setDormitory($this);
        }

        return $this;
    }

    public function removeStaff(Staff $staff): static
    {
        if ($this->staff->removeElement($staff)) {
            // set the owning side to null (unless already changed)
            if ($staff->getDormitory() === $this) {
                $staff->setDormitory(null);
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

    public function addReview(Review $review): static
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setDormitory($this);
        }

        return $this;
    }

    public function removeReview(Review $review): static
    {
        if ($this->reviews->removeElement($review)) {
            // set the owning side to null (unless already changed)
            if ($review->getDormitory() === $this) {
                $review->setDormitory(null);
            }
        }

        return $this;
    }
}