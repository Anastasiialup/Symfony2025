<?php

namespace App\Entity;

use App\Repository\DormitoryRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
// ДОДАНО: Імпорт для Symfony Validator Constraints
use Symfony\Component\Validator\Constraints as Assert;
// ДОДАНО: Імпорт для UniqueEntity
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: DormitoryRepository::class)]
// Обмеження на рівні класу: назва гуртожитку має бути унікальною
#[UniqueEntity(fields: ['name'], message: 'Гуртожиток з такою назвою вже існує.')]
class Dormitory
{
    public const ROOM_READ = 'room:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['dormitory:read', self::ROOM_READ])]
    private ?int $id = null;

    /**
     * ОБМЕЖЕННЯ: Обов'язкове, унікальне поле, мінімальна та максимальна довжина.
     */
    #[ORM\Column(length: 255)]
    #[Groups(['dormitory:read', self::ROOM_READ])]
    #[Assert\NotBlank(message: 'Назва гуртожитку не може бути порожньою.')]
    #[Assert\Length(
        min: 5,
        max: 255,
        minMessage: 'Назва повинна містити мінімум {{ limit }} символів.',
        maxMessage: 'Назва не може перевищувати {{ limit }} символів.'
    )]
    private ?string $name = null;

    /**
     * ОБМЕЖЕННЯ: Максимальна довжина. Поле може бути NULL.
     */
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['dormitory:read', self::ROOM_READ])]
    #[Assert\Length(
        max: 255,
        maxMessage: 'Адреса не може перевищувати {{ limit }} символів.'
    )]
    private ?string $address = null;

    /**
     * ОБМЕЖЕННЯ: Максимальна довжина, може бути NULL.
     */
    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['dormitory:read'])]
    #[Assert\Length(
        max: 255,
        maxMessage: 'Назва міста не може перевищувати {{ limit }} символів.'
    )]
    private ?string $city = null;

    /**
     * ОБМЕЖЕННЯ: Валідація формату телефонного номера (опціонально), може бути NULL.
     */
    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['dormitory:read'])]
    #[Assert\Length(
        max: 50,
        maxMessage: 'Телефонний номер не може перевищувати {{ limit }} символів.'
    )]
    #[Assert\Regex(
        pattern: '/^(\+?38)?\s?(\(0\d{2}\)|\s?\d{2})\s?\d{3}[\s-]?\d{2}[\s-]?\d{2}$/',
        message: 'Невірний формат телефонного номера. Спробуйте +380XX XXX XX XX.',
        htmlPattern: '^\+?[0-9\s\-\(\)]{5,50}$' // Для HTML5 валідації
    )]
    private ?string $phone = null;

    /**
     * @var Collection<int, Room>
     */
    #[ORM\OneToMany(targetEntity: Room::class, mappedBy: 'dormitory')]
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